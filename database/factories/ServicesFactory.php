<?php

namespace Database\Factories;

use App\Models\services;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<services>
 */
class ServicesFactory extends Factory
{
    protected $model = services::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->sentence(3);

        return [
            'name' => $name,
            'service_slug' => Str::slug($name),
            'image_path' => 'services/'.fake()->uuid().'.jpg',
            'description' => fake()->paragraph(),
            'is_published' => false,
            'user_id' => User::factory()->admin(),
        ];
    }
}
