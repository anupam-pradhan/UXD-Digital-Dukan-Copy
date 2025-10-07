<?php

namespace App\Http\Controllers\API\V1\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Customer; // Assuming you have a Customer model
use App\Models\Category; // Assuming you have a Category model
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Models\Product;

class CategoryController extends Controller
{
    //

    public function index(Request $request, string $slug)
    {
        $customer = Customer::where('username', $slug)->first();

        if (! $customer) {
            return response()->json([
                'status'  => false,
                'message' => 'Customer not found.',
            ], 404);
        }

        $categories = Category::query()
            ->select('id', 'name', 'slug', 'hide_show')
            ->where('is_active', true) // category itself must be active
            ->where('hide_show', true)
            ->whereHas('products', function ($q) use ($customer) {
                $q->where('customer_id', $customer->id)
                ->where('is_active', true); // only categories with active products
            })
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'desc')
            ->get();

        return response()->json([
            'status'     => true,
            'message'    => 'Customer categories fetched successfully.',
            'categories' => $categories,
        ]);
    }


    public function show(Request $request)
    {
        $status = strtolower((string) $request->query('filter'));
        $customer = $request->user('customer');

        if (! $customer) {
            return response()->json([
                'status' => false,
                'message' => 'Customer not found.'
            ], 404);
        }

        $categories = Category::query()
            ->forCustomer($customer->id)
            ->select('id', 'name', 'slug', 'hide_show')
            ->addSelect(DB::raw('sort_order AS sorting'))
            ->addSelect(DB::raw('is_active AS enabled'))
            ->when($status !== 'all', function ($q) use ($status) {
                if ($status === 'disabled') {
                    $q->where('is_active', 0);
                } else {
                    $q->where('is_active', 1);
                }
            })
            ->withCount([
                'products as products_count' => function ($q) use ($customer) {
                    $q->where('customer_id', $customer->id)
                    ->where('is_active', 1); // optional: only count active products
                }
            ])
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'desc')
            ->get();

        return response()->json([
            'message'    => 'Customer categories fetched successfully.',
            'categories' => $categories,
        ]);
    }


    public function create(Request $request)
    {

        $customer = $request->user('customer');

        if (! $customer) {
            return response()->json([
                'status' => false,
                'message' => 'Customer not found.'
            ], 404);
        }

        $activeCategories = Category::where('customer_id', $customer->id)
            ->where('is_active', true)
            ->count();

        if ($activeCategories >= 12) {
            return response()->json([
                'status' => false,
                'message' => 'Maximum of 12 active categories allowed per customer.',
            ], 422);
        }
        // Only accept "name" from the client; we will generate "slug"
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);



        $request->validate([
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('categories', 'name')
                    ->where(fn ($q) => $q->where('customer_id', $customer->id)),
            ],
            // If you also accept slug from client and want it unique per customer:
            // 'slug' => [
            //     'nullable', 'string', 'max:255',
            //     Rule::unique('categories', 'slug')
            //         ->where(fn ($q) => $q->where('customer_id', $customer->id)),
            // ],
        ]);

        // Base slug from name
        $base = Str::slug($validated['name']);
        $slug = $base !== '' ? $base : Str::random(6);

        // Ensure uniqueness within THIS customer's namespace
        $suffix = 1;
        while (
            Category::where('customer_id', $customer->id)
                ->where('slug', $slug)
                ->exists()
        ) {
            $suffix++;
            $slug = $base . '-' . $suffix;
            // (optional) cap the slug length if you have a DB length constraint
            // $slug = Str::limit($slug, 255, '');
        }

        $category = Category::create([
            'name'        => $validated['name'],
            'slug'        => $slug,
            'customer_id' => $customer->id,
            'is_active'   => true,
            'sort_order'  => 0, // Default sort order
        ]);

        return response()->json([
            'message'  => 'Category created successfully.',
            'category' => $category,
        ]);
    }

    public function update(Request $request, $id)
    {
        $customer = $request->user('customer');
        if (! $customer) {
            return response()->json([
                'status'  => false,
                'message' => 'Customer not found.'
            ], 404);
        }

        $category = Category::where('customer_id', $customer->id)->find($id);
        if (! $category) {
            return response()->json([
                'status'  => false,
                'message' => 'Category not found.'
            ], 404);
        }

        // All fields are OPTIONAL on update:
        // - name: when present, must be unique per customer; also triggers slug regeneration
        // - is_active: optional boolean
        // - sort_order: optional integer
        $validated = $request->validate([
            'name' => [
                'required_without_all:is_active,sort_order',
                'string',
                'max:255',
                Rule::unique('categories', 'name')
                    ->where(fn ($q) => $q->where('customer_id', $customer->id))
                    ->ignore($category->id),
            ],
            'is_active' => [
                'required_without_all:name,sort_order',
                'boolean',
            ],
            'sort_order' => [
                'required_without_all:name,is_active',
                'integer',
            ],
        ], [
            // Optional: unify the error message so the user sees a single clear line
            'name.required_without_all'       => 'Provide at least one of name, is_active, or sort_order.',
            'is_active.required_without_all'  => 'Provide at least one of name, is_active, or sort_order.',
            'sort_order.required_without_all' => 'Provide at least one of name, is_active, or sort_order.',
        ]);

        // Enforce "max 12 active categories" ONLY when flipping inactive -> active
        if (
            array_key_exists('is_active', $validated)
            && (bool)$validated['is_active'] === true
            && (bool)$category->is_active === false
        ) {
            $activeCount = Category::where('customer_id', $customer->id)
                ->where('is_active', true)
                ->count();

            if ($activeCount >= 12) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Maximum of 12 active categories allowed per customer.',
                ], 422);
            }
        }

        $updates = $validated;

        // If the name is being changed, regenerate a unique slug exactly as in create()
        if (array_key_exists('name', $validated)) {
            $newName = trim($validated['name']);
            if ($newName !== '' && $newName !== $category->name) {
                $base = Str::slug($newName);
                $slug = $base !== '' ? $base : Str::random(6);

                // Ensure uniqueness within THIS customer's namespace, excluding this record
                $suffix = 1;
                while (
                    Category::where('customer_id', $customer->id)
                        ->where('slug', $slug)
                        ->where('id', '!=', $category->id)
                        ->exists()
                ) {
                    $suffix++;
                    $slug = $base . '-' . $suffix;
                    // (optional) enforce DB length cap if needed
                    // $slug = Str::limit($slug, 255, '');
                }

                $updates['slug'] = $slug;
            }
        }

        // 👉 Detect only the disable transition (true -> false)
        $wasActive   = (bool) $category->is_active;
        $willBeActive = array_key_exists('is_active', $validated)
            ? (bool) $validated['is_active']
            : $wasActive;
        $disablingNow = ($wasActive === true && $willBeActive === false);

        // Persist updates (may include name, slug, is_active, sort_order — any subset)
        // Then, if we disabled the category, bulk-disable linked products in this category
        DB::transaction(function () use ($category, $updates, $disablingNow, $customer) {
            $category->update($updates);

            if ($disablingNow) {
                // Fast single UPDATE over products table; no loops.
                Product::disableByCategory($customer->id, $category->id);
            }
        });

        return response()->json([
            'message'  => 'Category updated successfully.',
            'category' => $category,
        ]);
    }



    public function reorder(Request $request)
    {
        $customer = $request->user('customer');
        if (!$customer) {
            return response()->json(['status' => false, 'message' => 'Customer not found.'], 404);
        }

        // Validate payload: an array of {id, sort_order}
        $data = $request->validate([
            '*'            => ['required', 'array'],
            '*.id'         => ['required', 'integer', 'min:1'],
            '*.sort_order' => ['required', 'integer', 'min:0'],
        ]);

        // Extract ids
        $ids = collect($data)->pluck('id')->unique()->values()->all();
        if (empty($ids)) {
            return response()->json(['status' => false, 'message' => 'No items provided.'], 422);
        }

        // Ensure all ids belong to this customer
        $ownedIds = Category::where('customer_id', $customer->id)
            ->whereIn('id', $ids)
            ->pluck('id')
            ->all();

        if (count($ownedIds) !== count($ids)) {
            return response()->json(['status' => false, 'message' => 'One or more categories not found or unauthorized.'], 403);
        }

        // Build a single SQL UPDATE with CASE ... WHEN for performance
        $cases = [];
        $bindings = [];
        foreach ($data as $row) {
            $cases[] = "WHEN ? THEN ?";
            $bindings[] = $row['id'];
            $bindings[] = $row['sort_order'];
        }
        $caseSql = implode(' ', $cases);

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $bindings = array_merge($bindings, $ids);

        DB::transaction(function () use ($customer, $caseSql, $placeholders, $bindings) {
            $sql = "
                UPDATE categories
                SET sort_order = CASE id $caseSql END,
                    updated_at = NOW()
                WHERE customer_id = ?
                AND id IN ($placeholders)
            ";
            // Append customer_id binding at end or adjust order accordingly
            // We added ids at the end, so push customer_id just before them
            // Rebuild bindings to match the SQL order:
            // [id1, sort1, id2, sort2, ..., customer_id, id1, id2, ...]
            $pairs = array_slice($bindings, 0, -count(explode(',', $placeholders)));
            $idsOnly = array_slice($bindings, -count(explode(',', $placeholders)));
            $finalBindings = array_merge($pairs, [$customer->id], $idsOnly);

            DB::update($sql, $finalBindings);
        });

        // // Return the updated ordering snapshot
        // $updated = Category::where('customer_id', $customer->id)
        //     ->whereIn('id', $ids)
        //     ->get(['id', 'sort_order'])
        //     ->sortBy('sort_order')
        //     ->values();

        return response()->json([
            'message'  => 'Sort orders updated successfully.',
            'count'    => count($ids)
        ]);
    }


    /**
     * Toggle visibility of a single category (visible <-> hidden)
     */
    public function toggleVisibility(Request $request, int $id)
    {
        $customer = $request->user('customer');
        if (! $customer) {
            return response()->json(['status' => false, 'message' => 'Customer not found.'], 404);
        }

        $category = Category::where('customer_id', $customer->id)->find($id);
        if (! $category) {
            return response()->json(['status' => false, 'message' => 'Category not found.'], 404);
        }

        $category->hide_show = ! (bool) $category->hide_show;
        $category->save();

        return response()->json([
            'message'  => 'Category visibility updated.',
            'category' => [
                'id'       => $category->id,
                'visible'  => (bool)$category->hide_show,
            ],
        ]);
    }

    public function destroy(Request $request, int $id)
    {
        $customer = $request->user('customer');
        if (! $customer) {
            return response()->json([
                'status' => false,
                'message' => 'Customer not found.',
            ], 404);
        }

        $category = Category::where('customer_id', $customer->id)->find($id);
        if (! $category) {
            return response()->json([
                'status' => false,
                'message' => 'Category not found.',
            ], 404);
        }

        // Count products in this category for this customer
        $total    = $category->products()->where('customer_id', $customer->id)->count();
        $active   = $category->products()->where('customer_id', $customer->id)->where('is_active', true)->count();
        $inactive = $total - $active;

        // If products exist, block deletion and return counts
        if ($total > 0) {
            return response()->json([
                'status'  => false,
                'message' => 'Cannot delete category because products are linked to it.',
                'counts'  => [
                    'total'    => $total,
                    'active'   => $active,
                    'inactive' => $inactive,
                ],
                'note'    => 'Please shift or delete the products manually before deleting this category.',
            ], 422);
        }

        // Safe to delete
        $category->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Category deleted successfully.',
        ]);
    }


}
