<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductDetails;
use App\Models\BannerImage;
use App\Models\CustomerCopy;
use App\Services\Media\R2Service;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;
use App\Http\Middleware\CacheApiResponse as ApiCache;


class CopyCustomerService
{
    private const PIN_LIMIT = 20; // no longer used, retained only for BC

    public function __construct(protected R2Service $r2) {}

    public function copy(CustomerCopy $copy): array
    {
        $source = Customer::with([
            'bannerImages' => fn($q) => $q->orderBy('sort_order'),
            'categories'   => fn($q) => $q->orderBy('sort_order')->orderBy('id'),
        ])->findOrFail($copy->source_customer_id);

        $nameAffix  = ' ' . ltrim($copy->name_affix ?: 'Copy');
        $slugSuffix = $copy->slug_suffix ?: '-copy';

        $totalBanners  = BannerImage::where('customer_id', $source->id)->count();
        $totalProducts = Product::where('customer_id', $source->id)->count();
        $totalImages   = ProductDetails::whereIn('product_id',
            Product::where('customer_id', $source->id)->pluck('id')
        )->count();

        $this->pushProgress($copy, 'init', 2, [
            'totals'     => ['banners'=>$totalBanners,'products'=>$totalProducts,'images'=>$totalImages],
            'processed'  => ['banners'=>0,'products'=>0,'images'=>0],
        ]);

        // 1) Create target customer
        $new = DB::transaction(function () use ($source, $copy, $nameAffix) {
            $new = $source->replicate([
                'username','email','logo','logo_public_id', 'phone_number',
                'created_at','updated_at','deleted_at','password','remember_token',
            ]);

            $new->username       = $copy->new_username;
            $new->name           = trim(($source->name ?? '').$nameAffix);
            $new->business_name  = trim(($source->business_name ?? '').$nameAffix);
            $new->is_active      = $source->is_active;

            // Reuse URL; do not claim ownership
            $new->logo           = $source->logo;
            $new->logo_public_id = null;
            $new->setAttribute('phone_number', null);
            $new->setAttribute('userphone', null);

            // password = phone or default
            $plain = NULL;
            $new->password = $plain;
            $new->password_enc = $plain;
            $new->saveOrFail();
            return $new;
        });

        $this->pushProgress($copy, 'branding', 8, ['branding_copied' => $source->logo ? 1 : 0]);

        // 2) BANNERS — point to existing URLs; public_id stays NULL (requires nullable column)
        $bannersProcessed = 0;
        foreach ($source->bannerImages as $b) {
            BannerImage::create([
                'customer_id' => $new->id,
                'public_id'   => null,             // keep ownership clean
                'secure_url'  => $b->secure_url,
                'sort_order'  => $b->sort_order,
                'is_active'   => $b->is_active,
            ]);
            $bannersProcessed++;
            $this->incrementProcessed($copy, 'banners', $totalBanners);
        }
        $this->pushProgress($copy, 'banners', 16, ['processed' => ['banners' => $bannersProcessed]]);

        $nameAffix = "";
        $slugSuffix = "";
        // 3) CATEGORIES
        $catIdMap = [];
        foreach ($source->categories as $cat) {
            $newName  = trim(($cat->name ?? '').$nameAffix);
            $baseSlug = Str::slug(($cat->slug ?: $cat->name) . $slugSuffix, '-');
            $newSlug  = $this->uniqueCategorySlug($new->id, $baseSlug);

            $copyCat = Category::create([
                'customer_id' => $new->id,
                'name'        => $newName,
                'slug'        => $newSlug,
                'is_active'   => $cat->is_active,
                'sort_order'  => $cat->sort_order ?? 0,
            ]);
            $catIdMap[$cat->id] = $copyCat->id;
        }
        $this->pushProgress($copy, 'categories', 22);

        // 4) PRODUCTS — copy as-is (no pin logic modification)
        $sourceProducts = Product::where('customer_id', $source->id)->orderBy('id')->get();
        $productIdMap = []; $createdCount = 0;

        foreach ($sourceProducts as $p) {
            $newName  = trim(($p->name ?? '').$nameAffix);
            $baseSlug = Str::slug(($p->slug ?: $p->name) . $slugSuffix, '-');
            $newSlug  = $this->uniqueProductSlug($new->id, $baseSlug);
            $newCatId = $p->category_id ? ($catIdMap[$p->category_id] ?? null) : null;

            $rawPrice = $p->getRawOriginal('price');
            $priceToCopy = is_numeric($rawPrice) ? $rawPrice : 0;

            $np = Product::create([
                'customer_id' => $new->id,
                'category_id' => $newCatId,
                'name'        => $newName,
                'slug'        => $newSlug,
                'price'       => $priceToCopy,
                'description' => $p->description,
                // ✅ exact copy; do NOT force active for pins
                'is_active'   => $p->is_active,
                'sort_order'  => $p->sort_order ?? 0,
                'stock_qty'   => $p->stock_qty ?? 0,
                'is_pinned'   => ((int) $p->is_pinned === 1),
                'pin_order'   => $p->pin_order,
                'pinned_at'   => $p->pinned_at,
            ]);

            $productIdMap[$p->id] = $np->id;
            $createdCount++;
            $this->incrementProcessed($copy, 'products', $totalProducts);
        }
        $this->pushProgress($copy, 'products-created', 36, ['processed' => ['products' => $createdCount]]);

        // 5) PRODUCT IMAGES — reuse URLs; public_id stays NULL (nullable required)
        $rows = ProductDetails::whereIn('product_id', array_keys($productIdMap))
            ->orderBy('product_id')->orderBy('sort_order')
            ->get(['product_id','image','sort_order','is_primary']);

        $inserted = 0;
        foreach (array_chunk($rows->all(), 1000) as $chunk) {
            $payload = [];
            foreach ($chunk as $row) {
                $srcPid = (int) $row->product_id;
                $dstPid = (int) ($productIdMap[$srcPid] ?? 0);
                if ($dstPid === 0) continue;

                $payload[] = [
                    'product_id' => $dstPid,
                    'image'      => $row->image,
                    'public_id'  => null,          // keep ownership clean
                    'sort_order' => $row->sort_order,
                    'is_primary' => $row->is_primary,
                ];
            }
            if (!empty($payload)) {
                ProductDetails::insert($payload);
                $inserted += count($payload);
                $this->incrementProcessedImages($copy, min($inserted, $totalImages), $totalImages);
            }
        }
        $this->pushProgress($copy, 'details-done', 92, ['processed' => ['images' => $inserted]]);

        // 6) 🚫 Removed: normalization of pins (by request)

        // blow away cached pages for source + new customer
        ApiCache::clearForSlug($source->username);
        ApiCache::clearForSlug($new->username);

        $this->pushProgress($copy, 'done', 100);

        return [
            'branding_copied' => (int) (!empty($source->logo)),
            'banners_copied'  => (int) $totalBanners,
            'category_count'  => count($catIdMap),
            'product_count'   => (int) $totalProducts,
            'image_count'     => (int) $inserted,
            'new_customer_id' => $new->id,
        ];
    }

    /* ---------------- metrics helpers ---------------- */

    private function pushProgress(CustomerCopy $copy, string $phase, int $progress, array $extra = []): void
    {
        $m = (array) $copy->metrics;
        $m['phase']    = $phase;
        $m['progress'] = $progress;
        foreach ($extra as $k => $v) {
            if (in_array($k, ['totals','processed'], true)) {
                $m[$k] = array_merge((array) ($m[$k] ?? []), (array) $v);
            } else {
                $m[$k] = $v;
            }
        }
        $copy->update(['metrics' => $m]);
    }

    private function incrementProcessed(CustomerCopy $copy, string $what, int $total): void
    {
        $m = (array) $copy->metrics;
        $p = (array) ($m['processed'] ?? []);
        $p[$what] = (int) (($p[$what] ?? 0) + 1);
        $m['processed'] = $p;

        $phase = $what === 'banners' ? 'banners' : 'products-created';
        $base  = $what === 'banners' ? 8 : 22;
        $span  = $what === 'banners' ? 8 : 14;
        $progress = $total > 0 ? $base + (int) floor(($p[$what] / $total) * $span) : $base;

        $m['phase']    = $phase;
        $m['progress'] = min(36, $progress);
        $copy->update(['metrics' => $m]);
    }

    private function incrementProcessedImages(CustomerCopy $copy, int $done, int $total): void
    {
        $m = (array) $copy->metrics;
        $proc = (array) ($m['processed'] ?? []);
        $proc['images'] = $done;
        $m['processed'] = $proc;

        $base = 85; $span = 7;
        $m['phase'] = 'inserting-details';
        $m['progress'] = $total > 0 ? $base + (int) floor(($done / $total) * $span) : $base;

        $copy->update(['metrics' => $m]);
    }

    /* ---------------- uniqueness helpers ---------------- */

    private function uniqueCategorySlug(int $customerId, string $base): string
    {
        $slug = $base !== '' ? $base : Str::random(6);
        $candidate = $slug; $i = 1;
        while (Category::where('customer_id', $customerId)->where('slug', $candidate)->exists()) {
            $candidate = $slug.'-'.(++$i);
        }
        return $candidate;
    }

    private function uniqueProductSlug(int $customerId, string $base): string
    {
        $slug = $base !== '' ? $base : Str::random(6);
        $candidate = $slug; $i = 1;
        while (Product::where('customer_id', $customerId)->where('slug', $candidate)->exists()) {
            $candidate = $slug.'-'.(++$i);
        }
        return $candidate;
    }
}
