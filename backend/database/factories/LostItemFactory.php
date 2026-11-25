<?php

namespace Database\Factories;

use App\Models\Group;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\LostItem>
 */
class LostItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'group_id' => Group::factory(),
            'reported_by' => User::factory(),
            'title' => fake()->words(2, true),
            'description' => fake()->optional()->sentence(),
            'status' => 'perdido',
        ];
    }
}
