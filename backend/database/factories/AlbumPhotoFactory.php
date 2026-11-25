<?php

namespace Database\Factories;

use App\Models\Group;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\AlbumPhoto>
 */
class AlbumPhotoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'group_id' => Group::factory(),
            'uploaded_by' => User::factory(),
            'image_url' => fake()->imageUrl(),
        ];
    }
}
