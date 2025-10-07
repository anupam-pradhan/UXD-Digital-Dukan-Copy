<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema; // ✅ add this
use Illuminate\Support\Str;
use App\Models\Customer;

class GenerateCustomerCatalog extends Command
{
    protected $signature = 'catalog:generate
        {username : Customer username}
        {--categories=6 : Total categories to (re)create}
        {--heavy=2 : Number of heavy categories (200+ each)}
        {--heavy-min=210 : Min products per heavy category}
        {--heavy-max=260 : Max products per heavy category}
        {--light-min=8 : Min products per light category}
        {--light-max=18 : Max products per light category}
        {--pin=220 : Total products to pin for homepage}
        {--pin-strategy=sort : sort|random (global order before slicing)}
        {--pin-per-heavy= : Optional comma list to force pin splits per heavy category, e.g. "120,120"}
        {--images=2 : Images per product (1 primary + N-1 extras)}
        {--stable-images : Append ?lock=<product_id> so images don\'t change}
        {--purge : Delete existing products/details/categories for this customer first}
        {--dry-run : Show plan only}
        {--themes= : Semicolon groups for heavy cats: "Cake:Chocolate,Vanilla;Dress:Floral,Satin"}';

    protected $description = 'Generate a large customer catalog (theme-aware names + images, no uploads).';

    public function handle(): int
    {
        $username    = (string) $this->argument('username');
        $categoriesN = (int) $this->option('categories');
        $heavyN      = (int) $this->option('heavy');
        $heavyMin    = (int) $this->option('heavy-min');
        $heavyMax    = (int) $this->option('heavy-max');
        $lightMin    = (int) $this->option('light-min');
        $lightMax    = (int) $this->option('light-max');
        $pinTotal    = (int) $this->option('pin');
        $pinStrategy = (string) $this->option('pin-strategy');
        $pinPerHeavy = (string) ($this->option('pin-per-heavy') ?? '');
        $imagesEach  = max(1, (int) $this->option('images'));
        $stableImgs  = (bool) $this->option('stable-images');
        $purge       = (bool) $this->option('purge');
        $dryRun      = (bool) $this->option('dry-run');
        $themesArg   = (string) ($this->option('themes') ?? '');

        if ($heavyN > $categoriesN) {
            $this->error('heavy cannot exceed total categories.');
            return self::FAILURE;
        }
        if ($heavyMin > $heavyMax || $lightMin > $lightMax) {
            $this->error('Invalid min/max ranges.');
            return self::FAILURE;
        }

        $customer = Customer::where('username', $username)->first();
        if (!$customer) {
            $this->error("Customer '{$username}' not found.");
            return self::FAILURE;
        }
        $customerId = $customer->id;

        // Distribution
        $dist = [];
        for ($i = 1; $i <= $categoriesN; $i++) {
            $dist[$i] = ($i <= $heavyN)
                ? random_int($heavyMin, $heavyMax)
                : random_int($lightMin, $lightMax);
        }
        $totalPlanned = array_sum($dist);

        // Themes
        $heavyThemes = [];
        if (trim($themesArg) !== '') {
            $groups = array_values(array_filter(array_map('trim', explode(';', $themesArg))));
            foreach ($groups as $idx => $group) {
                [$base, $wordsStr] = array_pad(explode(':', $group, 2), 2, '');
                $base  = trim($base);
                $words = array_values(array_filter(array_map('trim', explode(',', $wordsStr))));
                if ($base !== '' && !empty($words)) {
                    $heavyThemes[$idx + 1] = ['base' => $base, 'words' => $words];
                }
            }
        }

        // Optional pin split per heavy cat
        $pinSplit = null;
        if ($pinPerHeavy !== '') {
            $arr = array_map('intval', array_filter(array_map('trim', explode(',', $pinPerHeavy))));
            if (count($arr) !== $heavyN) {
                $this->error("--pin-per-heavy must have exactly {$heavyN} values, got ".count($arr));
                return self::FAILURE;
            }
            if (array_sum($arr) > $pinTotal) {
                $this->error("Sum of --pin-per-heavy exceeds --pin.");
                return self::FAILURE;
            }
            $pinSplit = $arr;
        }

        // Plan
        $this->info("Plan for '{$username}': {$categoriesN} categories ({$heavyN} heavy), total ≈ {$totalPlanned}, pin {$pinTotal}, images/product {$imagesEach}");
        foreach ($dist as $i => $n) {
            $tag = ($i <= $heavyN) ? '(heavy)' : '(light)';
            $themeNote = ($i <= $heavyN && isset($heavyThemes[$i]))
                ? " theme={$heavyThemes[$i]['base']}[".implode(',', $heavyThemes[$i]['words'])."]"
                : '';
            $this->line(sprintf("  - Category %d: %d %s%s", $i, $n, $tag, $themeNote));
        }
        if ($pinSplit) {
            $this->line("  - Pin split across heavy cats: ".implode(', ', $pinSplit));
        }
        if ($dryRun) {
            $this->warn('Dry-run: no writes.');
            return self::SUCCESS;
        }

        // Purge
        if ($purge) {
            $this->warn("Purging existing customer data (products, product_details, categories)...");
            $pids = DB::table('products')->where('customer_id', $customerId)->pluck('id')->all();
            if ($pids) DB::table('product_details')->whereIn('product_id', $pids)->delete();
            DB::table('products')->where('customer_id', $customerId)->delete();
            DB::table('categories')->where('customer_id', $customerId)->delete();
        }

        // Generate
        DB::transaction(function () use (
            $customerId, $categoriesN, $heavyN, $dist, $imagesEach, $pinTotal, $pinStrategy, $pinSplit, $heavyThemes, $stableImgs
        ) {
            $now = now();

            // 1) Categories (theme_keyword if column exists)
            $catRows = [];
            $hasThemeKeyword = Schema::hasColumn('categories', 'theme_keyword'); // ✅ fixed
            for ($i = 1; $i <= $categoriesN; $i++) {
                $isHeavy = $i <= $heavyN;
                $base = ($isHeavy && isset($heavyThemes[$i])) ? $heavyThemes[$i]['base'] : "Category {$i}";
                $name = $isHeavy ? "Category Heavy {$i} - {$base}" : "Category {$i}";
                $row = [
                    'customer_id' => $customerId,
                    'industry_id' => null,
                    'name'        => $name,
                    'slug'        => Str::slug($name) . '-' . Str::lower(Str::random(4)),
                    'is_active'   => 1,
                    'hide_show'   => 1,
                    'sort_order'  => $i,
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ];
                if ($hasThemeKeyword) {
                    $row['theme_keyword'] = $isHeavy && isset($heavyThemes[$i])
                        ? Str::lower($heavyThemes[$i]['base'])
                        : null;
                }
                $catRows[] = $row;
            }
            DB::table('categories')->insert($catRows);

            // Build select list safely
            $select = ['id','sort_order','name'];
            if ($hasThemeKeyword) $select[] = 'theme_keyword';

            $categories = DB::table('categories')
                ->where('customer_id', $customerId)
                ->orderBy('sort_order')
                ->get($select); // ✅ safe select

            // Map: category_id => keyword
            $catKw = [];
            foreach ($categories as $cat) {
                $idx = (int) $cat->sort_order;
                $kw  = null;
                if ($hasThemeKeyword && !empty($cat->theme_keyword)) {
                    $kw = Str::lower($cat->theme_keyword);
                } elseif ($idx <= $heavyN && isset($heavyThemes[$idx])) {
                    $kw = Str::lower($heavyThemes[$idx]['base']);
                }
                $catKw[$cat->id] = $kw ?: 'product';
            }

            // 2) Products
            $globalSort = 1;
            $priceMin = 99; $priceMax = 9999;

            foreach ($categories as $cat) {
                $idx  = (int) $cat->sort_order;
                $need = $dist[$idx] ?? 0;
                if ($need <= 0) continue;

                $isHeavy = $idx <= $heavyN;
                $theme   = $isHeavy ? ($heavyThemes[$idx] ?? null) : null;

                $batch = [];
                for ($j = 1; $j <= $need; $j++) {
                    if ($theme && !empty($theme['words'])) {
                        $w = $theme['words'][array_rand($theme['words'])];
                        $name = "{$theme['base']} {$w} {$j}";
                    } else {
                        $name = "Product {$cat->id}-{$j}";
                    }
                    $batch[] = [
                        'category_id' => $cat->id,
                        'customer_id' => $customerId,
                        'name'        => $name,
                        'slug'        => Str::slug($name) . '-' . Str::lower(Str::random(5)),
                        'description' => fake()->optional(0.5)->paragraph(2),
                        'price'       => random_int($priceMin, $priceMax),
                        'is_active'   => 1,
                        'is_pinned'   => 0,
                        'pin_order'   => null,
                        'pinned_at'   => null,
                        'stock_qty'   => random_int(0, 500),
                        'sort_order'  => $globalSort++,
                        'created_by'  => null,
                        'created_at'  => $now,
                        'updated_at'  => $now,
                    ];
                }
                foreach (array_chunk($batch, 1000) as $chunk) {
                    DB::table('products')->insert($chunk);
                }
            }

            // 3) Pinning
            // 3) Pin homepage set (supports optional per-heavy split)
            $all = DB::table('products')
                ->where('customer_id', $customerId)
                ->orderBy('sort_order')
                ->get(['id','category_id']);

            $allIds = $all->pluck('id')->all();
            $pinTotal = min($pinTotal, count($allIds));

            $pinList = [];
            if ($pinSplit) {
                $heavyCatIds = $categories->where('sort_order', '<=', $heavyN)->pluck('id')->values();
                foreach ($heavyCatIds as $hIndex => $catId) {
                    $need = $pinSplit[$hIndex] ?? 0;
                    if ($need <= 0) continue;
                    $subset = $all->where('category_id', $catId)->pluck('id')->values()->all();
                    $take = array_slice($subset, 0, $need);
                    $pinList = array_merge($pinList, $take);
                }
                if (count($pinList) < $pinTotal) {
                    $remaining = array_values(array_diff($allIds, $pinList));
                    $pinList = array_merge($pinList, array_slice($remaining, 0, $pinTotal - count($pinList)));
                }
            } else {
                $pinList = $allIds;
                if ($pinStrategy === 'random') shuffle($pinList);
                $pinList = array_slice($pinList, 0, $pinTotal);
            }

            // ✅ Guard: keep only IDs that actually exist (avoid accidental INSERT paths)
            $existing = DB::table('products')->whereIn('id', $pinList)->pluck('id')->all();
            $existingSet = array_flip($existing);

            // Rebuild in final order (1..N) for existing only
            $ordered = [];
            foreach ($pinList as $id) if (isset($existingSet[$id])) $ordered[] = $id;

            // Nothing to pin?
            if (empty($ordered)) {
                // no-op
            } else {
                // Build a CASE expression for pin_order
                $cases = [];
                $idsForWhere = [];
                $rank = 1;
                foreach ($ordered as $id) {
                    $id = (int)$id;
                    $cases[] = "WHEN {$id} THEN {$rank}";
                    $idsForWhere[] = $id;
                    $rank++;
                }
                $caseSql = implode(' ', $cases);
                $idsList = implode(',', $idsForWhere);

                // Single UPDATE that only affects existing rows
                DB::update("
                    UPDATE products
                    SET
                        is_pinned = 1,
                        pin_order = CASE id {$caseSql} END,
                        pinned_at = NOW(),
                        updated_at = NOW()
                    WHERE id IN ({$idsList})
                ");
            }


            // 4) Images (loremflickr)
            $prodMeta = DB::table('products')
                ->where('customer_id', $customerId)
                ->orderBy('sort_order')
                ->get(['id','category_id','name']);

            $rows = [];
            foreach ($prodMeta as $pm) {
                $baseKw = $catKw[$pm->category_id] ?? 'product';

                $secondary = null;
                foreach (preg_split('/\s+/', (string) $pm->name) as $tok) {
                    $tok = strtolower(preg_replace('/[^a-z0-9]+/', '', $tok));
                    if ($tok && $tok !== $baseKw && strlen($tok) >= 3) { $secondary = $tok; break; }
                }

                $kwPath = $baseKw . ($secondary ? ',' . $secondary : '');
                $lock   = $stableImgs ? ('?lock='.$pm->id) : '';

                // ---- helper (inline-friendly) ----------------------------------------------
                $buildPicsum = function (string $kwPath, $productId, $lock, int $w = 800, int $h = 800): string {
                    // Extract lock value if it's like "?lock=123" (legacy loremflickr style)
                    $lockSeed = '';
                    if (is_string($lock) && preg_match('/lock=([A-Za-z0-9\-_.]+)/', $lock, $m)) {
                        $lockSeed = $m[1];
                    } elseif (is_numeric($lock)) {
                        $lockSeed = (string) $lock;
                    } elseif (is_string($lock) && $lock !== '') {
                        $lockSeed = $lock;
                    }

                    // Slugify keywords for deterministic seed
                    $kwSlug = trim(preg_replace('/[^A-Za-z0-9]+/', '-', strtolower($kwPath)), '-');

                    // Build stable seed: keyword + product id + lock
                    $seed = implode('-', array_filter([$kwSlug, $productId, $lockSeed]));
                    if ($seed === '') {
                        // Absolute fallback to avoid identical images
                        $seed = 'pd-' . $productId;
                    }

                    // Optional: add grayscale/blur via query if you ever want
                    // $qs = '?grayscale=1&blur=1';
                    $qs = '';

                    return 'https://picsum.photos/seed/' . rawurlencode($seed) . "/{$w}/{$h}{$qs}";
                };

                // ---- your row (replace loremflickr URL) ------------------------------------
                $imageUrl = $buildPicsum($kwPath, $pm->id, $lock, 800, 800);

                $rows[] = [
                    'product_id' => $pm->id,
                    'image'      => $imageUrl,   // e.g., https://picsum.photos/seed/cake-red-velvet-2695-123/800/800
                    'public_id'  => null,
                    'sort_order' => 0,
                    'is_primary' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];


                // extras
                for ($ix = 1; $ix < $imagesEach; $ix++) {
                    // Reuse stable lock but make each extra deterministic: ?lock=<product_id>-e<ix>
                    $extraLock = $stableImgs ? ('?lock=' . $pm->id . '-e' . $ix) : '';
                    $extraUrl  = $buildPicsum($kwPath, $pm->id, $extraLock, 800, 800);

                    $rows[] = [
                        'product_id' => $pm->id,
                        'image'      => $extraUrl, // e.g. https://picsum.photos/seed/cake-2695-e1/800/800
                        'public_id'  => null,
                        'sort_order' => $ix,
                        'is_primary' => 0,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

            }
            foreach (array_chunk($rows, 1000) as $chunk) {
                DB::table('product_details')->insert($chunk);
            }
        });

        // Summary
        $counts = [
            'categories' => DB::table('categories')->where('customer_id', $customerId)->count(),
            'products'   => DB::table('products')->where('customer_id', $customerId)->count(),
            'pinned'     => DB::table('products')->where('customer_id', $customerId)->where('is_pinned', 1)->count(),
            'images'     => DB::table('product_details')
                               ->join('products','products.id','=','product_details.product_id')
                               ->where('products.customer_id',$customerId)->count(),
        ];
        $this->info("Done ➜ Categories: {$counts['categories']}, Products: {$counts['products']}, Pinned: {$counts['pinned']}, Images: {$counts['images']}");
        return self::SUCCESS;
    }
}
