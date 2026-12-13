<?php

namespace Database\Factories;

use App\Models\partners;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<partners>
 */
class PartnersFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $name = fake()->unique()->company(),
            'slug' => Str::slug($name),
            'image_path' => 'partners/logo.png',
            'website_link' => fake()->unique()->url(),
            'contact_email' => fake()->unique()->safeEmail(),
            'contact_phone' => fake()->unique()->numerify('+2547########'),
            'published' => false,
            'user_id' => User::factory()->admin(),
        ];
    }
}
