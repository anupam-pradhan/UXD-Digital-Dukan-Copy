<?php

namespace App\Http\Controllers\API\V1\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Customer;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

use App\Http\Requests\UploadImagesRequest;
use App\Http\Requests\ReplaceImageRequest;

use App\Support\CloudinaryUrl;
use App\Support\Slugger;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use App\Models\ProductDetails;
use App\Services\CloudinaryService;
use App\Http\Requests\ProductCreateRequest;
use App\Http\Requests\ProductUpdateRequest;

use App\Services\Media\R2Service;

class CustomerProductController extends Controller
{
    /** Pagination default */
    const ITEMS_PER_PAGE = 20;
    const PINNED_PER_PAGE = 50;

    /** Business caps */
    const MAX_ACTIVE_PER_CATEGORY   = 1000;   // max active in a category
    const MAX_PINNED_PER_CUSTOMER   = 500;   // max pinned per customer
    const MAX_ACTIVE_PER_CUSTOMER   = 1000;  // max active per customer
    const MAX_TOTAL_PER_CUSTOMER    = 1000;  // max total created per customer (active+inactive)

    // ---------- Small helpers ----------

    private function jsonLimitError(string $message, array $extra = [], int $code = 422)
    {
        return response()->json(array_merge([
            'status'  => false,
            'message' => $message,
        ], $extra), $code);
    }

    private function totalCountForCustomer(int $customerId, bool $forUpdate = false): int
    {
        $q = Product::where('customer_id', $customerId);
        if ($forUpdate) $q->lockForUpdate();
        return (int) $q->count();
    }

    private function activeCountForCustomer(int $customerId, bool $forUpdate = false): int
    {
        $q = Product::where('customer_id', $customerId)->where('is_active', 1);
        if ($forUpdate) $q->lockForUpdate();
        return (int) $q->count();
    }

    private function activeCountForCategory(int $customerId, int $categoryId, bool $forUpdate = false): int
    {
        $q = Product::where('customer_id', $customerId)
            ->where('category_id', $categoryId)
            ->where('is_active', 1);
        if ($forUpdate) $q->lockForUpdate();
        return (int) $q->count();
    }

    private function pinnedCountForCustomer(int $customerId, bool $forUpdate = false): int
    {
        $q = Product::where('customer_id', $customerId)->where('is_pinned', 1);
        if ($forUpdate) $q->lockForUpdate();
        return (int) $q->count();
    }

    // ---------- Public endpoints ----------

    public function index(Request $request, $slug)
    {
        // 1) Customer by username
        $customer = Customer::where('username', $slug)->first();
        if (! $customer) {
            return response()->json([
                'status'  => false,
                'message' => 'Customer not found.',
            ], 404);
        }

        $customer->makeHidden(['password','created_at','updated_at','deleted_at','remember_token']);

        // 2) Base query: customer's products (active only), with relations
        $perPage = (int) $request->query('per_page', self::ITEMS_PER_PAGE);

        $productQuery = $customer->products()
            ->with(['images', 'category'])
            ->where('is_active', true);

        // 3) Optional category filter
        $hasCategory = $request->has('category') && filled($request->query('category'));
        if ($hasCategory) {
            $categorySlug = $request->query('category');
            $category = Category::where('slug', $categorySlug)
                ->where('customer_id', $customer->id)
                ->first();

            if (! $category) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Category not found.',
                ], 404);
            }

            $productQuery->where('category_id', $category->id)
                         ->orderBy('sort_order', 'asc')
                         ->orderBy('id', 'desc'); // no pin ordering within a category
        } else {
            // 4) No category: only pinned, ordered by pin_order asc then id desc
            $productQuery->where('is_pinned', true)
                         ->orderBy('pin_order', 'asc')
                         ->orderBy('id', 'desc');
        }

        // 5) Paginate
        $products = $productQuery->paginate($perPage);

        return response()->json([
            'message'  => 'Customer and products fetched successfully.',
            'customer' => $customer,
            'products' => $products,
        ]);
    }

    public function show($slug, $productSlug)
    {
        // Step 1: Find the customer by username
        $customer = Customer::where('username', $slug)->first();

        if (! $customer) {
            return response()->json([
                'status' => false,
                'message' => 'Customer not found.'
            ], 404);
        }

        // Step 2: Find the product by slug
        $product = $customer->products()
            ->with(['images', 'category'])
            ->where('slug', $productSlug)
            ->first();

        if (! $product) {
            return response()->json([
                'status' => false,
                'message' => 'Product not found.'
            ], 404);
        }

        return response()->json([
            'message'  => 'Product details fetched successfully.',
            'customer' => $customer,
            'product'  => $product,
        ]);
    }

    public function fetch(Request $request)
    {
        $status = strtolower((string) $request->query('filter'));
        $customer = $request->user('customer');
        if (! $customer) {
            return response()->json([
                'status' => false,
                'message' => 'Customer not found.'
            ], 404);
        }


        $categorySlug = $request->query('category'); // e.g. ?category=cakes
        $reorderMode = $categorySlug && ($status === '' || $status === 'enabled');
        $perPage      = $reorderMode ? (int) self::PINNED_PER_PAGE : (int) self::ITEMS_PER_PAGE;

        // Base scope: customer's products, with firstImage + category
        $scoped = $customer->products()
            ->select('id', 'name', 'slug', 'category_id', 'is_active', 'sort_order', 'stock_qty', 'price', 'is_pinned')
            ->with([
                'firstImage:id,product_id,image',
                'category:id,customer_id,name,slug',
            ])
            // Filter by category slug within SAME customer
            ->when($categorySlug, function ($q) use ($categorySlug, $customer) {
                $q->whereHas('category', function ($qq) use ($categorySlug, $customer) {
                    $qq->where('slug', $categorySlug)
                       ->where('customer_id', $customer->id);
                });
            });

        // Apply list status
        $list = clone $scoped;
        switch ($status) {
            case 'enabled':
                $list->where('is_active', 1)
                     ->where('stock_qty', '>', 0);
                break;
            case 'disabled':
                $list->where('is_active', 0)
                     ->where('stock_qty', '>', 0);
                break;
            case 'out-of-stock':
                $list->outOfStock(); // assume local scope: stock_qty <= 0
                break;
            case 'all':
            default:
                // no extra filter
                break;
        }

        // Order + paginate
        // $products = $list
        //     ->orderBy('id', 'desc')
        //     ->paginate($perPage);

        if ($reorderMode) {
            // In category reordering mode: sort_order ASC, id DESC
            // Use COALESCE to avoid NULLs breaking the sequence if some rows lack sort_order
            $list->orderByRaw('COALESCE(sort_order, 0) ASC')
                ->orderBy('id', 'DESC');
        } else {
            // Default ordering
            $list->orderBy('id', 'DESC');
        }
        $products = $list->paginate($perPage);

        // Totals (same customer + optional category; ignore current status)
        $totalsBase      = clone $scoped;
        $activeCount     = (clone $totalsBase)->where('is_active', 1)->where('stock_qty', '>', 0)->count();
        $inactiveCount   = (clone $totalsBase)->where('is_active', 0)->where('stock_qty', '>', 0)->count();
        $outOfStockCount = (clone $totalsBase)->outOfStock()->count();

        return response()->json([
            'message' => 'Customer products fetched successfully.',
            'counts'  => [
                'active'        => $activeCount,
                'inactive'      => $inactiveCount,
                'out_of_stock'  => $outOfStockCount,
            ],
            'filters' => [
                'status'   => $status,
                'category' => $categorySlug,
                'per_page' => $perPage,
            ],
            'products' => $products, // includes pagination meta
        ]);
    }

    public function fetchPinned(Request $request)
    {
        $customer = $request->user('customer');
        if (! $customer) {
            return response()->json([
                'status' => false,
                'message' => 'Customer not found.'
            ], 404);
        }

        $perPage      = (int) $request->query('per_page', self::PINNED_PER_PAGE);
        // Base scope: pinned + active
        $scoped = $customer->products()
            ->select('id', 'name', 'slug', 'category_id', 'is_active', 'sort_order', 'stock_qty', 'price', 'is_pinned', 'pin_order')
            ->with([
                'firstImage:id,product_id,image',
                'category:id,customer_id,name,slug',
            ])
            ->where('is_active', true)
            ->where('is_pinned', true);


        //     ->orderBy('pin_order', 'asc')
        //     ->orderBy('id', 'desc');

        // $products = $scoped->get();
        $products = $scoped
            ->orderBy('pin_order', 'asc')
            ->orderBy('id', 'desc')
            ->paginate($perPage);
        $countPinned = $scoped->count();

        return response()->json([
            'message'  => 'Pinned products fetched successfully.',
            'products' => $products,
            'count'    => $countPinned
        ]);
    }

    public function changeStatus(Request $request, $id)
    {
        $customer = $request->user('customer');
        if (! $customer) {
            return response()->json(['status' => false, 'message' => 'Customer not found.'], 404);
        }
        $target = $request->boolean('is_active');

        return DB::transaction(function () use ($customer, $id, $target) {
            // Lock the product row
            $product = Product::where('customer_id', $customer->id)->lockForUpdate()->find($id);
            if (!$product) {
                return response()->json(['status'=>false,'message'=>'Product not found.'], 404);
            }

            // Only enforce on transitions to active
            if ($target && ! (bool)$product->is_active) {
                // store active cap (100)
                $activeStore = $this->activeCountForCustomer($customer->id, true);
                if ($activeStore >= self::MAX_ACTIVE_PER_CUSTOMER) {
                    return $this->jsonLimitError('Store limit reached: at most '.self::MAX_ACTIVE_PER_CUSTOMER.' active products per store.');
                }

                // category active cap (20)
                $categoryId = (int) $product->category_id;
                $activeInCategory = $this->activeCountForCategory($customer->id, $categoryId, true);
                if ($activeInCategory >= self::MAX_ACTIVE_PER_CATEGORY) {
                    return $this->jsonLimitError('Category limit reached: at most '.self::MAX_ACTIVE_PER_CATEGORY.' active products in this category.');
                }
            }

            // Apply only if different
            if ((bool)$product->is_active !== (bool)$target) {
                if ($target === false) {
                    // 👇 disable AND unpin in one go
                    $product->is_active = 0;
                    $product->is_pinned = 0;
                    $product->pin_order = null;
                    $product->pinned_at = null;
                    $product->save();
                } else {
                    // enable only; do NOT auto-pin (keep UX explicit)
                    $product->is_active = 1;
                    $product->save();
                }
            }

            return response()->json([
                'message'   => 'Product status updated successfully.',
                'is_active' => (bool)$product->is_active,
            ]);
        });
    }

    public function updateStock(Request $request, $id)
    {
        $customer = $request->user('customer');
        if (! $customer) {
            return response()->json(['status' => false, 'message' => 'Customer not found.'], 404);
        }

        // Validate input
        $data = $request->validate([
            'stock_qty' => ['required', 'integer', 'min:0'],
        ]);

        // 🔒 Scope by customer
        $product = $customer->products()->whereKey($id)->first();
        if (! $product) {
            return response()->json(['status' => false, 'message' => 'Product not found.'], 404);
        }

        $product->stock_qty = $data['stock_qty'];
        $product->save();

        return response()->json([
            'message' => 'Product stock updated successfully.',
        ]);
    }

    public function setPin(Request $request, $id)
    {
        $request->validate([
            'is_pinned' => ['required','boolean'],
        ]);

        $customer = $request->user('customer');
        if (!$customer) return response()->json(['status'=>false,'message'=>'Customer not found.'], 404);

        return DB::transaction(function () use ($customer, $id, $request) {
            $prod = Product::where('customer_id', $customer->id)->lockForUpdate()->find($id);
            if (!$prod) return response()->json(['status'=>false,'message'=>'Product not found.'], 404);

            $target = (bool) $request->boolean('is_pinned');
            if ($prod->is_pinned === $target) {
                return response()->json([
                    'message'   => 'No change needed.',
                    'is_pinned' => $prod->is_pinned,
                    'pin_order' => $prod->pin_order,
                ]);
            }

            if ($target) {
                // ⛔ enforce 20 pinned max
                $pinnedCount = $this->pinnedCountForCustomer($customer->id, true);
                if ($pinnedCount >= self::MAX_PINNED_PER_CUSTOMER) {
                    return $this->jsonLimitError('Pinned limit reached: at most '.self::MAX_PINNED_PER_CUSTOMER.' products can be pinned.');
                }

                // Pin: assign order if missing, set timestamp
                if ($prod->pin_order === null) {
                    $next = (int) Product::where('customer_id', $customer->id)
                        ->where('is_pinned', true)->max('pin_order');
                    $prod->pin_order = $next ? $next + 1 : 1;
                }
                $prod->is_pinned = true;
                $prod->pinned_at = now();
            } else {
                // Unpin
                $prod->is_pinned = false;
                $prod->pinned_at = null;
                $prod->pin_order = null;
            }

            $prod->save();

            return response()->json([
                'message'   => $target ? 'Pinned to home.' : 'Unpinned.',
                'is_pinned' => $prod->is_pinned,
                'pin_order' => $prod->pin_order,
            ]);
        });
    }

    public function create(ProductCreateRequest $request, R2Service $cloud)
    {
        $customer = $request->user('customer');
        if (!$customer) return response()->json(['status'=>false,'message'=>'Customer not found.'], 404);

        $customerId  = $customer->id;
        $username    = $customer->username;

        $name        = trim((string) $request->string('name'));
        $price       = (float) $request->input('price', 0);
        $files       = $request->file('images', []);
        $makePrimary = $request->boolean('make_primary', true);
        $description = $request->input('description');
        $categoryId  = (int) $request->input('category_id');
        $pIndex      = $request->input('primary_file_index', null);

        $slug = Slugger::uniqueForCustomer($name, $customerId);

        return DB::transaction(function () use (
            $customerId, $categoryId, $username, $name, $slug, $price, $files, $description, $makePrimary, $pIndex, $cloud
        ) {
            // ⛔ limits before inserting (counts locked)
            $totalStore = $this->totalCountForCustomer($customerId, true);
            if ($totalStore >= self::MAX_TOTAL_PER_CUSTOMER) {
                return $this->jsonLimitError('Store limit reached: at most '.self::MAX_TOTAL_PER_CUSTOMER.' products can be created.');
            }

            $activeStore = $this->activeCountForCustomer($customerId, true);
            if ($activeStore >= self::MAX_ACTIVE_PER_CUSTOMER) {
                return $this->jsonLimitError('Store limit reached: at most '.self::MAX_ACTIVE_PER_CUSTOMER.' active products per store.');
            }

            $activeInCategory = $this->activeCountForCategory($customerId, $categoryId, true);
            if ($activeInCategory >= self::MAX_ACTIVE_PER_CATEGORY) {
                return $this->jsonLimitError('Category limit reached: at most '.self::MAX_ACTIVE_PER_CATEGORY.' active products in this category.');
            }

            // ✅ proceed with create (new products are active by default here)
            $product = Product::create([
                'customer_id' => $customerId,
                'category_id' => $categoryId,
                'name'        => $name,
                'slug'        => $slug,
                'price'       => $price,
                'description' => $description,
                'is_active'   => true,
            ]);

            $folder  = $cloud->buildFolder($username, $product->id, 'products');
            $uploads = $cloud->uploadMany($files, $folder, ['context' => ['product_id' => (string)$product->id]]);

            $pos = 0;
            $created = [];
            foreach ($uploads as $up) {
                $optimized = $cloud->withDefaultOptimization($up['secure_url']);
                $created[] = ProductDetails::create([
                    'product_id' => $product->id,
                    'image'      => $optimized,
                    'public_id'  => $up['public_id'],
                    'sort_order' => ++$pos,
                    'is_primary' => false,
                ]);
            }

            if (!empty($created)) {
                if (is_numeric($pIndex) && isset($created[(int)$pIndex])) {
                    ProductDetails::where('product_id', $product->id)->update(['is_primary' => false]);
                    $created[(int)$pIndex]->update(['is_primary' => true]);
                } else {
                    $hasPrimary = ProductDetails::where('product_id', $product->id)->where('is_primary', true)->exists();
                    if ($makePrimary || !$hasPrimary) {
                        ProductDetails::where('product_id', $product->id)->update(['is_primary' => false]);
                        $created[0]->update(['is_primary' => true]);
                    }
                }
            }

            $product->load('images');
            return response()->json(['message' => 'Product created', 'data' => $product], 201);
        });
    }

    public function update(ProductUpdateRequest $request, R2Service $cloud, int $id)
    {
        $customer = $request->user('customer');
        if (!$customer) return response()->json(['status'=>false,'message'=>'Customer not found.'], 404);

        $product = Product::with('images')
            ->where('id', $id)
            ->where('customer_id', $customer->id)
            ->first();

        if (!$product) return response()->json(['status'=>false,'message'=>'Product not found.'], 404);

        $data              = $request->validated();
        $name              = $data['name'];
        $price             = $data['price'] ?? 0;
        $categoryId        = $data['category_id'];
        $description       = $data['description'];
        $deleteIds         = $data['delete_ids'] ?? [];
        $deletePublicIds   = $data['delete_public_ids'] ?? [];
        $primaryId         = $data['primary_id'] ?? null;
        $primaryPublicId   = $data['primary_public_id'] ?? null;
        $primaryFileIndex  = array_key_exists('primary_file_index', $data) ? $data['primary_file_index'] : null;
        $imagesOrderIds    = $data['images_order_ids'] ?? [];
        $imagesOrderPubs   = $data['images_order'] ?? [];
        $makePrimary       = array_key_exists('make_primary', $data) ? (bool)$data['make_primary'] : true;
        $files             = $request->file('images', []);
        $username          = $customer->username;

        return DB::transaction(function () use (
            $product, $customer, $name, $price, $categoryId, $description,
            $deleteIds, $deletePublicIds, $primaryId, $primaryPublicId, $primaryFileIndex,
            $imagesOrderIds, $imagesOrderPubs, $makePrimary, $files, $cloud, $username
        ) {
            // basic fields
            $updates = [];
            if ($name !== $product->name) {
                $updates['name'] = $name;
                $updates['slug'] = Slugger::uniqueForCustomer($name, $customer->id);
            }
            $updates['price']       = (float)$price;
            $updates['category_id'] = (int)$categoryId;
            $updates['description'] = $description;

            // If category is changing AND product is currently active → enforce category cap
            if ((int)$categoryId !== (int)$product->category_id && (bool)$product->is_active) {
                $activeInTarget = $this->activeCountForCategory($customer->id, (int)$categoryId, true);
                if ($activeInTarget >= self::MAX_ACTIVE_PER_CATEGORY) {
                    return $this->jsonLimitError('Category limit reached: at most '.self::MAX_ACTIVE_PER_CATEGORY.' active products in the target category.');
                }
            }

            if (!empty($updates)) $product->update($updates);

            // deletions by id
            if (!empty($deleteIds)) {
                $details = ProductDetails::query()
                    ->where('product_id', $product->id)
                    ->whereIn('id', $deleteIds)
                    ->get(['id','public_id']);
                $pubs = $details->pluck('public_id')->filter(fn($pid) => $pid && $cloud->isOwnedBy($username, $pid))->unique()->values()->all();
                foreach ($pubs as $pub) { try { $cloud->deleteByPublicId($pub); } catch (\Throwable $e) { \Log::warning("Cloudinary destroy failed: {$pub} :: ".$e->getMessage()); } }
                ProductDetails::whereIn('id', $details->pluck('id'))->delete();
            }

            // deletions by public_id
            if (!empty($deletePublicIds)) {
                $details = ProductDetails::query()
                    ->where('product_id', $product->id)
                    ->whereIn('public_id', $deletePublicIds)
                    ->get(['id','public_id']);
                $pubs = $details->pluck('public_id')->filter(fn($pid) => $pid && $cloud->isOwnedBy($username, $pid))->unique()->values()->all();
                foreach ($pubs as $pub) { try { $cloud->deleteByPublicId($pub); } catch (\Throwable $e) { \Log::warning("Cloudinary destroy failed: {$pub} :: ".$e->getMessage()); } }
                ProductDetails::whereIn('id', $details->pluck('id'))->delete();
            }

            // uploads
            $createdNew = [];
            if (!empty($files)) {
                $folder  = $cloud->buildFolder($username, $product->id, 'products');
                $uploads = $cloud->uploadMany($files, $folder, ['context' => ['product_id' => (string)$product->id]]);
                $maxOrder = (int) ProductDetails::where('product_id', $product->id)->max('sort_order');
                foreach ($uploads as $up) {
                    $optimized = $cloud->withDefaultOptimization($up['secure_url']);
                    $row = ProductDetails::create([
                        'product_id' => $product->id,
                        'image'      => $optimized,
                        'public_id'  => $up['public_id'],
                        'sort_order' => ++$maxOrder,
                        'is_primary' => false,
                    ]);
                    $createdNew[] = $row;
                }
            }

            // reordering (existing only; primary should be first in arrays we receive)
            if (!empty($imagesOrderIds)) {
                $pos = 0;
                foreach ($imagesOrderIds as $imgId) {
                    ProductDetails::where('product_id', $product->id)
                        ->where('id', (int)$imgId)
                        ->update(['sort_order' => ++$pos]);
                }
                // append anything not listed to the end preserving relative order
                $remaining = ProductDetails::where('product_id',$product->id)
                    ->whereNotIn('id', $imagesOrderIds)->orderBy('sort_order')->get('id');
                foreach ($remaining as $r) {
                    ProductDetails::where('id', $r->id)->update(['sort_order' => ++$pos]);
                }
            } elseif (!empty($imagesOrderPubs)) {
                $pos = 0;
                foreach ($imagesOrderPubs as $pub) {
                    ProductDetails::where('product_id', $product->id)
                        ->where('public_id', $pub)
                        ->update(['sort_order' => ++$pos]);
                }
                $remaining = ProductDetails::where('product_id',$product->id)
                    ->whereNotIn('public_id', $imagesOrderPubs)->orderBy('sort_order')->get('id');
                foreach ($remaining as $r) {
                    ProductDetails::where('id', $r->id)->update(['sort_order' => ++$pos]);
                }
            }

            // primary precedence: id → public_id → new file index → fallback
            if ($primaryId) {
                ProductDetails::where('product_id', $product->id)->update(['is_primary' => false]);
                ProductDetails::where('product_id', $product->id)
                    ->where('id', (int)$primaryId)
                    ->update(['is_primary' => true]);
            } elseif ($primaryPublicId) {
                ProductDetails::where('product_id', $product->id)->update(['is_primary' => false]);
                ProductDetails::where('product_id', $product->id)
                    ->where('public_id', $primaryPublicId)
                    ->update(['is_primary' => true]);
            } elseif ($primaryFileIndex !== null && isset($createdNew[(int)$primaryFileIndex])) {
                ProductDetails::where('product_id', $product->id)->update(['is_primary' => false]);
                $createdNew[(int)$primaryFileIndex]->update(['is_primary' => true]);
            } else {
                $hasPrimary = ProductDetails::where('product_id', $product->id)->where('is_primary', true)->exists();
                if (!$hasPrimary && $makePrimary) {
                    $first = ProductDetails::where('product_id', $product->id)->orderBy('sort_order')->first();
                    if ($first) {
                        ProductDetails::where('product_id', $product->id)->update(['is_primary' => false]);
                        $first->update(['is_primary' => true]);
                    }
                }
            }

            $product->load('images');
            return response()->json(['message' => 'Product updated', 'data' => $product], 200);
        });
    }

    public function select(Request $request, $id)
    {
        $customer = $request->user('customer');
        if (! $customer) {
            return response()->json(['status' => false, 'message' => 'Customer not found.'], 404);
        }
        $customerId = $customer->id;
        $product = Product::query()
            ->where('id', $id)
            ->when($customerId, fn($q) => $q->where('customer_id', $customerId))
            ->select('id', 'customer_id', 'name', 'slug', 'category_id', 'description', 'price', 'is_active', 'sort_order', 'stock_qty', 'is_pinned')
            ->with([
                'category:id,customer_id,name,slug',
                'images:id,product_id,image,is_primary',
            ])
            ->firstOrFail();

        $images = $product->images->map(function ($img) {
            return [
                'id'        => $img->id,
                'url'       => $img->image,
                'image'     => $img->image,
                'thumb_url' => $img->thumb_url,
                'blur_url'  => $img->blur_url,
                'is_primary'=> (bool)$img->is_primary,
            ];
        })->values()->all();

        $primaryIndex = 0;
        foreach ($images as $i => $img) {
            if (!empty($img['is_primary'])) { $primaryIndex = $i; break; }
        }

        $payload = [
            'id'           => $product->id,
            'name'         => $product->name,
            'slug'         => $product->slug,
            'description'  => $product->description, // HTML
            'price'        => $product->price,
            'category_id'  => $product->category_id,
            'images'       => $images,
            'primaryIndex' => $primaryIndex,
            'category'     => $product->category?->only(['id','customer_id','name','slug']),
            'is_active'    => (bool)$product->is_active,
            'sort_order'   => $product->sort_order,
            'stock_qty'    => $product->stock_qty,
            'is_pinned'    => (bool)$product->is_pinned,
        ];

        return response()->json([
            'message' => 'Customer product fetched successfully.',
            'ok'      => true,
            'product' => $payload,
        ]);
    }

    public function destroy(Request $request, R2Service $cloud, int $id)
    {
        $customer = $request->user('customer');
        if (!$customer) {
            return response()->json(['status' => false, 'message' => 'Customer not found.'], 404);
        }
        $username = $customer->username;

        // Load product with images & assert ownership
        $product = Product::with('images')
            ->where('id', $id)
            ->where('customer_id', $customer->id)
            ->first();

        if (!$product) {
            return response()->json(['status' => false, 'message' => 'Product not found.'], 404);
        }

        // Collect Cloudinary public_ids before touching DB
        $publicIds = ($product->images ?? collect())->pluck('public_id')
            ->filter(fn($pid) => $pid && $cloud->isOwnedBy($username, $pid))
            ->unique()
            ->values()
            ->all();

        $folder = $cloud->buildFolder($customer->username, $product->id, 'products');

        // 1) DB delete in a transaction (images -> product)
        DB::transaction(function () use ($product) {
            ProductDetails::where('product_id', $product->id)->delete();
            $product->delete(); // SoftDelete if enabled
        });

        // 2) Best-effort Cloudinary cleanup
        try {
            if (!empty($publicIds)) {
                $cloud->deleteManyByPublicId($publicIds);
            }
            // $cloud->deleteFolderIfEmpty($folder); // optional
        } catch (\Throwable $e) {
            Log::warning("Cloudinary cleanup warning for product {$id}: ".$e->getMessage(), [
                'public_ids' => $publicIds,
                'folder' => $folder,
            ]);
        }

        return response()->json([
            'message' => 'Product deleted',
            'data'    => ['id' => $id],
        ], 200);
    }

    public function TestUploadImages(UploadImagesRequest $request, R2Service $cloud)
    {
        $customer   = $request->user('customer');
        $customerId = $customer->id;
        $username   = $customer->username;

        $name        = trim((string) $request->string('name'));
        $price       = (float) $request->input('price', 0);
        $files       = $request->file('images', []);
        $makePrimary = $request->boolean('make_primary', true);

        $slug = Slugger::uniqueForCustomer($name, $customerId);

        return DB::transaction(function () use ($customerId, $username, $name, $slug, $price, $files, $makePrimary, $cloud) {
            // Enforce total + active caps before creating
            $totalStore = $this->totalCountForCustomer($customerId, true);
            if ($totalStore >= self::MAX_TOTAL_PER_CUSTOMER) {
                return $this->jsonLimitError('Store limit reached: at most '.self::MAX_TOTAL_PER_CUSTOMER.' products can be created.');
            }

            $activeStore = $this->activeCountForCustomer($customerId, true);
            if ($activeStore >= self::MAX_ACTIVE_PER_CUSTOMER) {
                return $this->jsonLimitError('Store limit reached: at most '.self::MAX_ACTIVE_PER_CUSTOMER.' active products per store.');
            }

            // 1) Create product (no category context here — adjust if you pass category_id)
            $product = Product::create([
                'customer_id' => $customerId,
                'name'        => $name,
                'slug'        => $slug,
                'price'       => $price,
                'is_active'   => true,
            ]);

            // 2) Uploads
            $folder = $cloud->buildFolder($username, $product->id, 'products');
            $pos = 0; $created = [];
            $uploads = $cloud->uploadMany($files, $folder, [
                'context' => ['product_id' => (string)$product->id],
            ]);

            foreach ($uploads as $up) {
                $optimized = $cloud->withDefaultOptimization($up['secure_url']);
                $created[] = ProductDetails::create([
                    'product_id' => $product->id,
                    'image'      => $optimized,
                    'public_id'  => $up['public_id'],
                    'sort_order' => ++$pos,
                    'is_primary' => false,
                ]);
            }

            // 4) Ensure exactly one primary
            if (!empty($created)) {
                $hasPrimary = ProductDetails::where('product_id', $product->id)
                    ->where('is_primary', true)
                    ->exists();

                if ($makePrimary || !$hasPrimary) {
                    ProductDetails::where('product_id', $product->id)->update(['is_primary' => false]);
                    $created[0]->update(['is_primary' => true]);
                }
            }

            $product->load('images');

            return response()->json([
                'message' => 'Product created',
                'data'    => $product,
            ], 201);
        });
    }

    public function reorderPinned(Request $request)
    {
        $customer = $request->user('customer');
        if (!$customer) {
            return response()->json(['status' => false, 'message' => 'Customer not found.'], 404);
        }

        // keep the same contract: id + 0-based to index
        $data = $request->validate([
            'id' => ['required', 'integer'],
            'to' => ['required', 'integer', 'min:0'],
        ]);

        // Wrap everything in a transaction + row locks for concurrency safety
        return DB::transaction(function () use ($customer, $data) {
            // Lock the pinned set ordering for this customer to avoid races
            $pinned = Product::query()
                ->where('customer_id', $customer->id)
                ->where('is_active', true)
                ->where('is_pinned', true)
                ->select('id', 'pin_order')
                ->orderBy('pin_order', 'asc')
                ->orderBy('id', 'desc')
                ->lockForUpdate()
                ->get();

            if ($pinned->isEmpty()) {
                return response()->json(['status' => false, 'message' => 'No pinned products found.'], 422);
            }

            // Ensure the moved product is actually in this pinned set
            $indexFrom = $pinned->search(fn ($p) => (int)$p->id === (int)$data['id']);
            if ($indexFrom === false) {
                return response()->json(['status' => false, 'message' => 'Product is not pinned.'], 422);
            }

            // Clamp target index to bounds
            $count   = $pinned->count();
            $indexTo = max(0, min((int)$data['to'], $count - 1));

            if ($indexFrom === $indexTo) {
                return response()->json(['status' => true, 'message' => 'No change.'], 200);
            }

            // Current integer pin_order sequence (already ordered asc,id desc)
            // Map index→pin_order; these are dense ints 0..N-1 (or similar)
            $fromPin = (int) $pinned[$indexFrom]->pin_order;

            // If your set is guaranteed dense, target pin = indexTo
            // If not guaranteed dense, derive it from the item currently at indexTo:
            $toPin = (int) $pinned[$indexTo]->pin_order;

            // Move within the same list by shifting a RANGE, not rewriting all rows
            if ($indexFrom < $indexTo) {
                // Moving DOWN: decrement the block between (fromPin, toPin] by 1
                Product::query()
                    ->where('customer_id', $customer->id)
                    ->where('is_active', true)
                    ->where('is_pinned', true)
                    ->where('pin_order', '>',  $fromPin)
                    ->where('pin_order', '<=', $toPin)
                    ->update([
                        'pin_order' => DB::raw('pin_order - 1'),
                    ]);

                // Place moved row at toPin
                Product::where('id', $data['id'])
                    ->where('customer_id', $customer->id)
                    ->update(['pin_order' => $toPin]);

            } else {
                // Moving UP: increment the block between [toPin, fromPin) by 1
                Product::query()
                    ->where('customer_id', $customer->id)
                    ->where('is_active', true)
                    ->where('is_pinned', true)
                    ->where('pin_order', '>=', $toPin)
                    ->where('pin_order', '<',  $fromPin)
                    ->update([
                        'pin_order' => DB::raw('pin_order + 1'),
                    ]);

                // Place moved row at toPin
                Product::where('id', $data['id'])
                    ->where('customer_id', $customer->id)
                    ->update(['pin_order' => $toPin]);
            }

            return response()->json([
                'status'  => true,
                'message' => 'Pinned order updated.',
                'data'    => [
                    'moved_id' => (int) $data['id'],
                    'from'     => $indexFrom,
                    'to'       => $indexTo,
                ],
            ], 200);
        });
    }



    public function reorderCategoryBasedProduct(Request $request)
    {
        $customer = $request->user('customer');
        if (!$customer) {
            return response()->json(['status' => false, 'message' => 'Customer not found.'], 404);
        }

        // Accept either category_id or category (slug). id + to are required.
        $data = $request->validate([
            'id'           => ['required', 'integer', 'exists:products,id'],
            'to'           => ['required', 'integer', 'min:0'],         // 0-based target index
            'category_id'  => ['nullable', 'integer'],
            'category'     => ['nullable', 'string'],
        ]);

        if (empty($data['category_id']) && empty($data['category'])) {
            return response()->json(['status' => false, 'message' => 'Provide category_id or category (slug).'], 422);
        }

        // Resolve category id (and assert ownership)
        if (!empty($data['category_id'])) {
            $cat = Category::where('id', (int)$data['category_id'])
                ->where('customer_id', $customer->id)
                ->first();
        }
        else {
            $cat = Category::where('slug', $data['category'])
                ->where('customer_id', $customer->id)
                ->first();
        }

        if (!$cat) {
            return response()->json(['status' => false, 'message' => 'Category not found.'], 404);
        }

        $categoryId = (int) $cat->id;
        $onlyActive = true;

        // Ensure the product exists for this customer and belongs to this category
        $product = Product::where('customer_id', $customer->id)->find($data['id']);
        if (!$product) {
            return response()->json(['status' => false, 'message' => 'Product not found.'], 404);
        }
        if ((int)$product->category_id !== $categoryId) {
            return response()->json(['status' => false, 'message' => 'Product does not belong to the specified category.'], 422);
        }

        return DB::transaction(function () use ($customer, $categoryId, $onlyActive, $data) {
            // Pull current category list in the same order used in UI:
            // COALESCE(sort_order,0) ASC, id DESC
            $query = Product::query()
                ->where('customer_id', $customer->id)
                ->where('category_id', $categoryId);

            if ($onlyActive) {
                $query->where('is_active', true);
            }

            $rows = $query
                ->lockForUpdate()
                ->orderByRaw('COALESCE(sort_order, 0) ASC')
                ->orderBy('id', 'DESC')
                ->get(['id', 'sort_order']);

            if ($rows->isEmpty()) {
                return response()->json(['status' => false, 'message' => 'No products found in this category to reorder.'], 422);
            }

            // Locate current index and clamp target
            $indexFrom = $rows->search(fn ($p) => (int)$p->id === (int)$data['id']);
            if ($indexFrom === false) {
                return response()->json(['status' => false, 'message' => 'Target product not in reorderable set.'], 422);
            }

            $indexTo = max(0, min((int)$data['to'], $rows->count() - 1));
            if ($indexFrom === $indexTo) {
                return response()->json(['status' => true, 'message' => 'No change.'], 200);
            }

            // Reorder in memory
            $arr   = $rows->values()->all();
            $moved = $arr[$indexFrom];
            array_splice($arr, $indexFrom, 1);
            array_splice($arr, $indexTo, 0, [$moved]);

            // Persist sequential sort_order = 0..N
            foreach ($arr as $i => $row) {
                Product::where('id', $row->id)->update(['sort_order' => $i]);
            }

            return response()->json([
                'status'  => true,
                'message' => 'Category order updated.',
                'data'    => [
                    'category_id' => $categoryId,
                    'moved_id'    => (int) $moved->id,
                    'from'        => $indexFrom,
                    'to'          => $indexTo,
                    'only_active' => $onlyActive,
                ],
            ], 200);
        });
    }

}
