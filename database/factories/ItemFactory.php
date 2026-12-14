<?php

namespace Database\Factories;

use App\Enums\ItemCondition;
use App\Enums\ItemStatus;
use App\Models\Category;
use App\Models\Material;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'owner_id' => User::factory(),
            'material_id' => fn () => Material::firstOrCreate(['name' => 'Acrylic'], [
                'category_id' => Category::firstOrCreate(['name' => 'Plastic'])->id, 'density' => 1180,
            ])->id,
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'condition' => ItemCondition::Used,
            'width' => 30,
            'height' => 20,
            'thickness' => 3,
            'quantity' => 5,
            'estimated_weight' => 1.062,
            'pickup_spot' => 'Library entrance',
            'status' => ItemStatus::Available,
        ];
    }
}
