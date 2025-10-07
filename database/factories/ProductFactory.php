<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use App\Models\Product;
use App\Models\ProductDetail;

class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $name = $this->faker->unique()->words(3, true);

        return [
            'category_id' => null, // set in seeder
            'customer_id' => null, // set in seeder
            'name'        => ucfirst($name),
            'slug'        => Str::slug($name) . '-' . $this->faker->unique()->numberBetween(1000, 9999),
            'description' => $this->faker->optional(0.6)->paragraph(2),
            'price'       => $this->faker->numberBetween(99, 9999),
            'is_active'   => 1,
            'is_pinned'   => 0,
            'pin_order'   => null,
            'pinned_at'   => null,
            'stock_qty'   => $this->faker->numberBetween(0, 500),
            'sort_order'  => $this->faker->numberBetween(1, 9999),
            'created_by'  => null,
        ];
    }

    public function configure()
    {
        return $this->afterCreating(function (Product $product) {
            // Map category ID → keyword
            $keyword = $this->resolveThemeKeyword($product->category_id);

            // Always create a primary + 1–2 extras
            ProductDetail::factory()->themed($keyword)->create([
                'product_id' => $product->id,
                'is_primary' => 1,
                'sort_order' => 0,
            ]);

            ProductDetail::factory()->count(2)->themed($keyword)->create([
                'product_id' => $product->id,
                'is_primary' => 0,
            ]);
        });
    }

    /**
     * Translate category_id into a keyword for images.
     */
    protected function resolveThemeKeyword(?int $categoryId): string
    {
        if (!$categoryId) return 'product';

        $category = \App\Models\Category::find($categoryId);
        if (!$category) return 'product';

        $name = strtolower($category->name);

        // crude mapping: you can expand with switch/case if needed
        if (str_contains($name, 'cake')) return 'cake';
        if (str_contains($name, 'dress')) return 'dress,floral';
        if (str_contains($name, 'shoe')) return 'shoes';
        if (str_contains($name, 'bag')) return 'bag';

        return 'product'; // fallback
    }
}
