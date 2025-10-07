<?php

namespace App\Http\Controllers\API\V1\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Customer; // Assuming you have a Customer model
use Illuminate\Support\Facades\Auth;
use App\Http\Requests\LogoManageRequest;
use App\Services\CloudinaryService;
use Illuminate\Support\Facades\DB;

use App\Models\HeaderTemplate;
use App\Models\ProductTemplate;
use App\Models\BannerImage;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;
use App\Http\Requests\BannerManageRequest;

use App\Services\Media\R2Service;
use App\Models\Category;
use App\Models\Product;



class CustomerController extends Controller
{
    //

    public function index(Request $request)
    {
        $slug = $request->route('slug');

        $customer = Customer::with(['bannerImages' => function ($q) {
            $q->orderBy('sort_order', 'asc')->orderBy('id', 'asc');
        }])->where('username', $slug)->first();

        if (! $customer) {
            return response()->json([
                'message' => 'Customer not found.',
                'status'  => 404,
            ], 404);
        }

        // Hide sensitive fields
        $payload = $customer->makeHidden([
            'password',
            'created_at',
            'updated_at',
            'deleted_at',
            'remember_token'
        ])->toArray();

        // Mark first banner as primary (optional)
        $payload['bannerImages'] = collect($payload['banner_images'] ?? [])->values()->map(function ($b, $i) {
            return array_merge($b, ['primary' => $i === 0]);
        });

        // Ensure consistent key naming (camelCase)
        unset($payload['banner_images']);

        return response()->json($payload, 200);
    }

    public function Theme(Request $request){
        $customer = $request->user('customer');
        if (! $customer) {
            return response()->json(['status'=>false,'message'=>'Customer not found.'], 404);
        }

        $header_template_id = (int) ($customer->header_template_id ?? 0);
        $product_template_id = (int) ($customer->product_template_id ?? 0);
        $headerTemplates = HeaderTemplate::query()
            ->orderBy('id')
            ->get(['id','name','template_image'])
            ->map(function ($h) use ($header_template_id) {
                return [
                    'id'             => $h->id,
                    'name'           => $h->name,
                    'template_image' => $h->template_image,
                    'selected'       => ($h->id === $header_template_id),
                ];
            });

        $productTemplates = ProductTemplate::query()
            ->orderBy('id')
            ->get(['id','name','template_image'])
            ->map(function ($h) use ($product_template_id) {
                return [
                    'id'             => $h->id,
                    'name'           => $h->name,
                    'template_image' => $h->template_image,
                    'selected'       => ($h->id === $product_template_id),
                ];
            });

        $banners = BannerImage::query()
                ->where('customer_id', $customer->id)
                ->orderByRaw('sort_order IS NULL ASC')
                ->orderBy('sort_order', 'asc')
                ->orderBy('id', 'asc')
                ->get(['id','public_id','secure_url', 'sort_order'])
                ->values()
                ->map(function ($b, $i) {
                    return [
                        'id'         => $b->id,
                        'public_id'  => $b->public_id,
                        'secure_url' => $b->secure_url,
                        'sort_order' => $b->sort_order,
                        'primary'    => ($i === 0),
                    ];
                });


        return response()->json([
            'status' => true,
            'data'   => [
                'customer' => [
                    'id'                  => $customer->id,
                    'logo'                => $customer->logo,
                    'header_template_id'  => $header_template_id,
                    'product_template_id' => $product_template_id,
                ],
                'header_templates'  => $headerTemplates,
                'product_templates' => $productTemplates,
                'banners'           => $banners,
            ],
        ], 200);
    }



    public function ChangeLogo(LogoManageRequest $request, R2Service $cloud){
        $customer = $request->user('customer');
        if (! $customer) {
            return response()->json([
                'status' => false,
                'message' => 'Customer not found.'
            ], 404);
        }

        $customerId = $customer->id;
        $username   = $customer->username;
        $file     = $request->file('logo');
        $optimize = $request->boolean('optimize', true);
        $folder = $cloud->buildFolder($username, 'logo', 'branding');

        return DB::transaction(function () use ($customer, $file, $cloud, $folder, $optimize, $username) {
            // 1) Delete prior logo (if tracked)
            if (!empty($customer->logo_public_id) && $cloud->isOwnedBy($username, $customer->logo_public_id)) {
                try {
                    $cloud->deleteByPublicId($customer->logo_public_id);
                } catch (\Throwable $e) {
                    Log::warning("Logo delete failed for customer {$customer->id}: ".$e->getMessage());
                }
            }

            // 2) Upload new one
            // Note: uploadImage() already sets overwrite+invalidate in options, safe for same public_id updates.
            $upload = $cloud->uploadImage($file, $folder, [
                'context' => ['customer_id' => (string) $customer->id],
            ]);

            $url = $upload['secure_url'] ?? null;
            if ($optimize && $url) {
                $url = $cloud->withDefaultOptimization($url);
            }

            // 3) Persist
            $customer->update([
                'logo'           => $url,
                'logo_public_id' => $upload['public_id'] ?? null,
            ]);

            return response()->json([
                'status'  => true,
                'message' => 'Logo updated successfully.',
                'data'    => [
                    'logo'           => $customer->logo,
                    'logo_public_id' => $customer->logo_public_id,
                ],
            ], 200);
        });
    }

    public function ChangeHeaderTemplate(Request $request)
    {
        $customer = $request->user('customer');
        if (! $customer) {
            return response()->json(['status' => false, 'message' => 'Customer not found.'], 404);
        }

        $data = $request->validate([
            'header_template_id' => ['required', 'integer', Rule::exists('header_templates', 'id')],
        ]);

        $customer->update([
            'header_template_id' => (int) $data['header_template_id'],
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Header template updated successfully.',
            'data'    => [
                'customer_id'        => $customer->id,
                'header_template_id' => $customer->header_template_id,
            ],
        ], 200);
    }


    public function ChangeProductTemplate(Request $request)
    {
        $customer = $request->user('customer');
        if (! $customer) {
            return response()->json(['status' => false, 'message' => 'Customer not found.'], 404);
        }

        $data = $request->validate([
            'product_template_id' => ['required', 'integer', Rule::exists('product_templates', 'id')],
        ]);

        $customer->update([
            'product_template_id' => (int) $data['product_template_id'],
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Product template updated successfully.',
            'data'    => [
                'customer_id'          => $customer->id,
                'product_template_id'  => $customer->product_template_id,
            ],
        ], 200);
    }



    public function ManageCovers(BannerManageRequest $request, R2Service $cloud)
    {
        $customer = $request->user('customer');
        if (! $customer) {
            return response()->json(['status' => false, 'message' => 'Customer not found.'], 404);
        }

        // Validate shape (light validation; you can move this to a FormRequest if you prefer)
        // $request->validate([
        //     'deleted_ids'   => ['array'],
        //     'deleted_ids.*' => ['integer', 'min:1'],
        //     'files'         => ['array'],
        //     'files.*'       => ['file', 'image', 'mimes:jpg,jpeg,png,webp,avif', 'max:5120'], // 5MB per image
        //     // no ordering in this endpoint by design
        // ]);

        $deletedIds = array_values(array_unique(array_map('intval', (array) $request->input('deleted_ids', []))));
        /** @var \Illuminate\Http\UploadedFile[] $files */
        $files = (array) $request->file('files', []); // unified from image/images/files via prepareForValidation()
        $optimize = (bool) $request->boolean('optimize', true);

        // Short-circuit: nothing to change
        if (empty($deletedIds) && empty($files)) {
            return response()->json([
                'status'  => true,
                'message' => 'No changes',
                'data'    => ['banners' => []],
            ], 200);
        }

        $username = $customer->username;
        // Keep banner uploads under a stable folder. Your CloudinaryService::buildFolder($username, $id, $suffix)
        // signature (as you used for logo) suggests: buildFolder(username, "banners", "branding" or "banners")
        $folder = $cloud->buildFolder($username, 'banners', 'branding');

        DB::beginTransaction();
        try {
            // 1) DELETE requested banners (only those owned by this customer)
            if (!empty($deletedIds)) {
                $toDelete = BannerImage::query()
                    ->where('customer_id', $customer->id)
                    ->whereIn('id', $deletedIds)
                    ->get(['id', 'public_id']);

                foreach ($toDelete as $row) {
                    if (!empty($row->public_id) && $cloud->isOwnedBy($username, $row->public_id)) {
                        try {
                            $cloud->deleteByPublicId($row->public_id);
                        } catch (\Throwable $e) {
                            Log::warning("Banner delete failed (public_id={$row->public_id}) for customer {$customer->id}: ".$e->getMessage());
                        }
                    }
                }

                BannerImage::query()
                    ->where('customer_id', $customer->id)
                    ->whereIn('id', $deletedIds)
                    ->delete();
            }

            // 2) UPLOAD new files (append at the end of sort_order)
            if (!empty($files)) {
                $nextSort = (int) BannerImage::query()
                    ->where('customer_id', $customer->id)
                    ->max('sort_order') + 1;

                foreach ($files as $file) {
                    // Upload to Cloudinary
                    $upload = $cloud->uploadImage($file, $folder, [
                        'context' => [
                            'customer_id' => (string) $customer->id,
                            'kind'        => 'banner',
                        ],
                    ]);

                    $secureUrl = $upload['secure_url'] ?? null;
                    if ($secureUrl) {
                        // Apply your default transformation if you use one
                        $secureUrl = $cloud->withDefaultOptimization($secureUrl);
                    }

                    BannerImage::create([
                        'customer_id' => $customer->id,
                        'public_id'   => $upload['public_id'] ?? null,
                        'secure_url'  => $secureUrl,
                        'sort_order'  => $nextSort++,
                        'is_active'   => true,
                    ]);
                }
            }

            DB::commit();

            // 3) Return the fresh list (same shape as Theme())
            $banners = BannerImage::query()
                ->where('customer_id', $customer->id)
                ->orderByRaw('sort_order IS NULL ASC')
                ->orderBy('sort_order', 'asc')
                ->orderBy('id', 'asc')
                ->get(['id','public_id','secure_url', 'sort_order'])
                ->values()
                ->map(function ($b, $i) {
                    return [
                        'id'         => $b->id,
                        'public_id'  => $b->public_id,
                        'secure_url' => $b->secure_url,
                        'sort_order' => $b->sort_order,
                        'primary'    => ($i === 0),
                    ];
                });

            return response()->json([
                'status'  => true,
                'message' => 'Covers updated successfully.',
                'data'    => [
                    'banners' => $banners,
                ],
            ], 200);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error("ManageCovers failed for customer {$customer->id}: ".$e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return response()->json([
                'status'  => false,
                'message' => 'Failed to update covers.',
            ], 500);
        }
    }

    public function fetchSettings(Request $request)
    {
        $customer = $request->user('customer');
        if (! $customer) {
            return response()->json([
                'status' => false,
                'message' => 'Customer not found.',
            ], 404);
        }

        // Server-side fallbacks (nice to have; frontend also applies defaults)
        $defaults = [
            'cta_button_text'               => 'Inquiry',
            'descriptions_page_button_text' => 'Place Order',
            'pin_home_title'                => '🏠 Home',
            'pin_home_title_status'         => true
        ];

        return response()->json([
            'status'  => true,
            'message' => 'Button settings fetched successfully.',
            'data'    => [
                'cta_button_text'                 => $customer->cta_button_text ?? $defaults['cta_button_text'],
                'cta_button_active'               => (bool) $customer->cta_button_active,
                'descriptions_page_button_text'   => $customer->descriptions_page_button_text ?? $defaults['descriptions_page_button_text'],
                'descriptions_page_button_active' => (bool) $customer->descriptions_page_button_active,
                'pin_home_title'                  => $customer->pin_home_title ?? $defaults['pin_home_title'],
                'pin_home_title_status'           => (bool) $customer->pin_home_title_status  ?? $defaults['pin_home_title_status'],
            ],
        ]);
    }

    public function updateSettings(Request $request)
    {
        $customer = $request->user('customer');
        if (! $customer) {
            return response()->json([
                'status'  => false,
                'message' => 'Customer not found.',
            ], 404);
        }

        // Validate only provided fields
        $validated = $request->validate([
            'cta_button_text'                 => ['sometimes', 'nullable', 'string', 'max:50'],
            'cta_button_active'               => ['sometimes', 'boolean'],
            'descriptions_page_button_text'   => ['sometimes', 'nullable', 'string', 'max:50'],
            'descriptions_page_button_active' => ['sometimes', 'boolean'],
            'pin_home_title'                  => ['sometimes', 'nullable', 'string', 'max:20'],
            'pin_home_title_status'           => ['sometimes', 'boolean'], // NEW
        ]);

        // Defaults if field is explicitly present but empty
        $defaults = [
            'cta_button_text'               => 'Inquiry',
            'descriptions_page_button_text' => 'Place Order',
            'pin_home_title'                => '🏠 Home',
        ];

        // Apply changes only for keys present in the request
        if ($request->has('cta_button_text')) {
            $v = trim((string) ($validated['cta_button_text'] ?? ''));
            $customer->cta_button_text = $v === '' ? $defaults['cta_button_text'] : $v;
        }

        if ($request->has('cta_button_active')) {
            $customer->cta_button_active = (bool) $validated['cta_button_active'];
        }

        if ($request->has('descriptions_page_button_text')) {
            $v = trim((string) ($validated['descriptions_page_button_text'] ?? ''));
            $customer->descriptions_page_button_text = $v === '' ? $defaults['descriptions_page_button_text'] : $v;
        }

        if ($request->has('descriptions_page_button_active')) {
            $customer->descriptions_page_button_active = (bool) $validated['descriptions_page_button_active'];
        }

        if ($request->has('pin_home_title')) {
            // Enforce 20-char max (safely) & default if blank
            $v = trim((string) ($validated['pin_home_title'] ?? ''));
            $v = mb_substr($v, 0, 20); // avoid DB truncation warnings
            $customer->pin_home_title = $v === '' ? $defaults['pin_home_title'] : $v;
        }

        // --- Business rules for pin_home_title_status (server truth) ---
        if ($request->has('pin_home_title_status')) {
            $desired = (bool) $validated['pin_home_title_status'];

            // Visible = hide_show = false (as per your note)
            $visibleCategoryCount = Category::forCustomer($customer->id)
                ->visible()   // hide_show = false
                ->active()    // is_active = true
                ->count();

            $visiblePinnedProductCount = Product::where('customer_id', $customer->id)
                ->active()    // is_active = true
                ->pinned()    // is_pinned = true
                ->count();


            $errors = [];

            if ($desired === false) {
                // DISABLE: must hide all visible categories AND have ≥1 visible pinned product
                if ($visibleCategoryCount > 0) {
                    $errors[] = "Hide all categories before disabling (currently {$visibleCategoryCount} visible).";
                }
                if ($visiblePinnedProductCount < 1) {
                    $errors[] = "At least 1 active pinned product is required to disable (currently {$visiblePinnedProductCount}).";
                }
            } else { // $desired === true
                // ENABLE: must have ≥1 category visible
                // if ($visibleCategoryCount < 1) {
                //     $errors[] = "Show at least 1 category to enable (currently {$visibleCategoryCount}).";
                // }
            }

            if (! empty($errors)) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Validation failed.',
                    'errors'  => [
                        'pin_home_title_status' => $errors,
                    ],
                    'meta'    => [
                        'visible_categories'        => $visibleCategoryCount,
                        'visible_pinned_products'   => $visiblePinnedProductCount,
                    ],
                ], 422);
            }

            // Passed business rules → persist
            $customer->pin_home_title_status = $desired;
        }

        $customer->save();

        return response()->json([
            'status'  => true,
            'message' => 'Button settings updated successfully.',
            'data'    => [
                'cta_button_text'                 => $customer->cta_button_text,
                'cta_button_active'               => (bool) $customer->cta_button_active,
                'descriptions_page_button_text'   => $customer->descriptions_page_button_text,
                'descriptions_page_button_active' => (bool) $customer->descriptions_page_button_active,
                'pin_home_title'                  => $customer->pin_home_title,
                'pin_home_title_status'           => (bool) $customer->pin_home_title_status, // NEW
            ],
        ]);
    }



    public function orderCovers(Request $request)
    {
        $customer = $request->user('customer');
        if (! $customer) {
            return response()->json(['status' => false, 'message' => 'Customer not found.'], 404);
        }

        // Allow empty array to be a no-op (frontend may sometimes skip order step)
        $validated = $request->validate([
            'orders'              => ['required', 'array'],
            'orders.*.id'         => ['required', 'integer'],
            'orders.*.sort_order' => ['required', 'integer', 'min:1'],
        ]);

        $rows = collect($validated['orders'])
            ->map(fn($r) => ['id' => (int)$r['id'], 'sort_order' => (int)$r['sort_order']])
            ->unique('id')
            ->values();

        if ($rows->isEmpty()) {
            return response()->json([
                'status'  => true,
                'message' => 'No changes',
            ], 200);
        }

        // Verify that all IDs belong to this customer
        $ids = $rows->pluck('id')->all();

        $ownedIds = BannerImage::query()
            ->where('customer_id', $customer->id)
            ->whereIn('id', $ids)
            ->pluck('id')
            ->all();

        if (count($ownedIds) !== count($ids)) {
            return response()->json([
                'status'  => false,
                'message' => 'One or more banner IDs are invalid for this customer.',
            ], 422);
        }

        // Apply order atomically
        DB::transaction(function () use ($rows, $customer) {
            foreach ($rows as $row) {
                BannerImage::query()
                    ->where('customer_id', $customer->id)
                    ->where('id', $row['id'])
                    ->update(['sort_order' => $row['sort_order']]);
            }
        });


        return response()->json([
            'status'  => true,
            'message' => 'Banner order updated successfully.',
        ], 200);
    }


    public function RemoveLogo(Request $request, R2Service $cloud)
    {
        $customer = $request->user('customer');
        if (! $customer) {
            return response()->json([
                'status' => false,
                'message' => 'Customer not found.'
            ], 404);
        }

        DB::beginTransaction();
        try {
            if (!empty($customer->logo_public_id) && $cloud->isOwnedBy($customer->username, $customer->logo_public_id)) {
                try {
                    $cloud->deleteByPublicId($customer->logo_public_id);
                } catch (\Throwable $e) {
                    Log::warning("Logo delete failed for customer {$customer->id}: ".$e->getMessage());
                }
            }

            $customer->update([
                'logo' => null,
                'logo_public_id' => null,
            ]);

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Logo removed successfully.',
                'data'    => [
                    'logo'           => null,
                    'logo_public_id' => null,
                ],
            ], 200);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error("RemoveLogo failed for customer {$customer->id}: ".$e->getMessage());
            return response()->json([
                'status' => false,
                'message' => 'Failed to remove logo.',
            ], 500);
        }
    }





    public function fetchProfile(Request $request)
    {
        $customer = $request->user('customer');
        // dd($customer);
        if (! $customer) {
            return response()->json([
                'status'  => false,
                'message' => 'Customer not found.',
                'custoer' => $customer
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data'   => [
                'email'          => (string) ($customer->email),
                'youtube_url'          => (string) ($customer->youtube_url),
                'username'       => (string) ($customer->username),
                'business_name'  => (string) ($customer->business_name ?? ''),
                'business_tagline'  => (string) ($customer->business_tagline ?? ''),
                'phone_number'          => (string) ($customer->phone_number ?? ''),          // Stored as E.164 e.g. +9198XXXXXXXX
                'instagram_id'   => (string) ($customer->instagram_id ?? ''),   // normalized handle (no '@')
                'whatsapp_number'       => (string) ($customer->whatsapp_number ?? ''),       // E.164
                'google_map_url' => (string) ($customer->google_map_url ?? ''),
            ],
        ], 200);
    }



    public function updateProfile(Request $request)
    {
        $customer = $request->user('customer');
        if (! $customer) {
            return response()->json([
                'status'  => false,
                'message' => 'Customer not found.',
            ], 404);
        }

        // --- Helpers (inline, local scope) ---
        $onlyDigits = function ($v) {
            return preg_replace('/\D+/', '', (string) $v);
        };

        // Normalize to Indian E.164 (+91XXXXXXXXXX); return "" if invalid
        $toE164IN = function ($v) use ($onlyDigits) {
            $raw = trim((string) $v);
            if ($raw === '') return '';
            if (preg_match('/^\+91\d{10}$/', $raw)) return $raw;

            $d = $onlyDigits($raw);
            if ($d === '') return '';
            $d = preg_replace('/^0+/', '', $d);               // strip leading 0s
            if (strlen($d) === 12 && str_starts_with($d, '91')) {
                $d = substr($d, 2);                            // drop '91' if present without '+'
            }
            if (strlen($d) === 10) return '+91'.$d;
            return '';
        };

        $isLikelyMapsUrl = function ($v) {
            return (bool) preg_match(
                '#^https?://(goo\.gl/maps|maps\.app\.goo\.gl|www\.google\.[a-z.]+/maps|maps\.google\.[a-z.]+)/#i',
                (string) $v
            );
        };

        $normalizeInstagram = function ($v) {
            $v = trim((string) $v);
            $v = preg_replace('/^@+/', '', $v);
            $v = preg_replace('#^https?://(www\.)?instagram\.com/#i', '', $v);
            $v = rtrim($v, '/');
            return $v;
        };

        $isYouTubeUrl = function ($v) {
            $v = trim((string) $v);
            if ($v === '') return false;
            return (bool) preg_match('#^https?://(www\.)?(youtube\.com|youtu\.be)/#i', $v);
        };

        $normalizeHttpUrl = function ($v) {
            $v = trim((string) $v);
            if ($v === '') return '';
            if (preg_match('#^https?://#i', $v)) return $v;
            // allow protocol-relative like //youtube.com
            if (str_starts_with($v, '//')) return 'https:'.$v;
            // bare domain/path
            return 'https://'.$v;
        };

        // --- Validate surface rules first (then custom transforms) ---
        $validated = $request->validate([
            'business_tagline'  => ['sometimes', 'nullable', 'string', 'max:160'],
            'phone_number'      => ['sometimes', 'nullable', 'string', 'max:32'],      // transform later
            'whatsapp_number'   => ['sometimes', 'nullable', 'string', 'max:32'],      // transform later
            'instagram_id'      => ['sometimes', 'nullable', 'string', 'max:64'],
            'google_map_url'    => ['sometimes', 'nullable', 'string', 'max:2048'],
            'youtube_url'       => ['sometimes', 'nullable', 'string', 'max:2048'],
            'email' => ['required', 'string', 'email', 'max:254', 'unique:customers,email,' . $customer->id],
        ]);

        // --- Transform & deeper validation ---
        $errors = [];

        // instagram (align with FE: letters/digits/dot/underscore ONLY; 1–30)
        if ($request->has('instagram_id')) {
            $ig = $normalizeInstagram($validated['instagram_id'] ?? '');
            if ($ig !== '' && !preg_match('/^[A-Za-z0-9._]{1,30}$/', $ig)) {
                $errors['instagram_id'] = 'Use letters, digits, dot or underscore (1–30).';
            } else {
                $validated['instagram_id'] = $ig;
            }
        }

        // phone & whatsapp → Indian E.164
        if ($request->has('phone_number')) {
            $p = $toE164IN($validated['phone_number'] ?? '');
            if ($p === '' && ($validated['phone_number'] ?? '') !== '') {
                $errors['phone_number'] = 'Enter a valid Indian mobile number.';
            } else {
                $validated['phone_number'] = $p; // "" if blank/none
            }
        }
        if ($request->has('whatsapp_number')) {
            $w = $toE164IN($validated['whatsapp_number'] ?? '');
            if ($w === '' && ($validated['whatsapp_number'] ?? '') !== '') {
                $errors['whatsapp_number'] = 'Enter a valid Indian mobile number.';
            } else {
                $validated['whatsapp_number'] = $w; // "" if blank/none
            }
        }

        // google maps
        if ($request->has('google_map_url')) {
            $url = $normalizeHttpUrl($validated['google_map_url'] ?? '');
            if ($url !== '' && ! $isLikelyMapsUrl($url)) {
                $errors['google_map_url'] = 'Add a valid Google Maps link (maps.app.goo.gl or google.com/maps).';
            } else {
                $validated['google_map_url'] = $url;
            }
        }

        // youtube
        if ($request->has('youtube_url')) {
            $y = $normalizeHttpUrl($validated['youtube_url'] ?? '');
            if ($y !== '' && ! $isYouTubeUrl($y)) {
                $errors['youtube_url'] = 'Enter a valid YouTube link (youtube.com or youtu.be).';
            } else {
                $validated['youtube_url'] = $y;
            }
        }

        // email
        if ($request->has('email')) {
            $em = trim((string) ($validated['email'] ?? ''));
            if ($em !== '' && ! filter_var($em, FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = 'Enter a valid email address.';
            } else {
                $validated['email'] = $em;
            }
        }

        if (!empty($errors)) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation failed.',
                'errors'  => $errors,
            ], 422);
        }

        // --- Persist only provided keys ---
        $dirty = false;
        $fillableKeys = [
            'business_tagline',
            'phone_number',
            'whatsapp_number',
            'instagram_id',
            'google_map_url',
            'youtube_url',
            'email',
        ];

        foreach ($fillableKeys as $key) {
            if ($request->has($key)) {
                $customer->{$key} = $validated[$key] ?? '';
                $dirty = true;
            }
        }

        if ($dirty) {
            $customer->save();
        }

        return response()->json([
            'status'  => true,
            'message' => 'Profile updated successfully.',
            'data'    => [
                'username'          => (string) ($customer->username ?? ''),
                'business_name'     => (string) ($customer->business_name ?? ''),
                'business_tagline'  => (string) ($customer->business_tagline ?? ''),
                'phone_number'      => (string) ($customer->phone_number ?? ''),
                'whatsapp_number'   => (string) ($customer->whatsapp_number ?? ''),
                'instagram_id'      => (string) ($customer->instagram_id ?? ''),
                'google_map_url'    => (string) ($customer->google_map_url ?? ''),
                'youtube_url'       => (string) ($customer->youtube_url ?? ''),
                'email'             => (string) ($customer->email ?? ''),
            ],
        ], 200);
    }









}
