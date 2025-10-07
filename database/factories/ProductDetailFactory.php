<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ProductDetailFactory extends Factory
{
    public function definition(): array
    {
        return [
            'image'      => "https://picsum.photos/seed/".$this->faker->uuid."/800/800",
            'public_id'  => null,
            'sort_order' => 0,
            'is_primary' => 0,
        ];
    }

    /**
     * Generate a themed image using loremflickr with keyword(s).
     *
     * @param string $keyword e.g. "cake" or "dress,floral"
     */
    public function themed(string $keyword): self
    {
        return $this->state(function () use ($keyword) {
            $kw = $keyword ?: 'product';
            return [
                'image' => "https://loremflickr.com/800/800/{$kw}",
                'public_id' => null,
            ];
        });
    }
}
