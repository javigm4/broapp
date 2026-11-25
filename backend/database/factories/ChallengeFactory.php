<?php

namespace Database\Factories;

use App\Models\Group;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Challenge>
 */
class ChallengeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'group_id' => Group::factory(),
            'created_by' => User::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->optional()->sentence(),
            'karma_reward' => fake()->numberBetween(10, 50),
            'target_user_id' => null,
            'status' => 'pending',
        ];
    }
}
