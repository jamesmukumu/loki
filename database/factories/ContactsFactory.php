<?php

namespace Database\Factories;

use App\Models\contacts;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<contacts>
 */
class ContactsFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'primary_phone_number' => '+254712345678',
            'secondary_phone_number' => null,
            'email' => fake()->safeEmail(),
            'office_location' => 'Nairobi, Kenya',
            'social_media_accounts' => [],
        ];
    }
}
