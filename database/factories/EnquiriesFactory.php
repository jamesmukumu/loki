<?php

namespace Database\Factories;

use App\EnquiryService;
use App\Models\enquiries;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<enquiries>
 */
class EnquiriesFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'phone_number' => fake()->phoneNumber(),
            'service_needed' => EnquiryService::CustomSoftware,
            'message' => fake()->paragraph(),
        ];
    }
}
