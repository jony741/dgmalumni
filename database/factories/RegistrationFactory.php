<?php

namespace Database\Factories;

use App\Models\Registration;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Registration>
 */
class RegistrationFactory extends Factory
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
            'father_name' => fake()->name('male'),
            'address' => fake()->city(),
            'last_class' => fake()->randomElement(Registration::CLASSES),
            'batch' => (string) fake()->numberBetween(1980, 2025),
            'phone' => '01'.fake()->numberBetween(3, 9).fake()->numerify('########'),
            'whatsapp' => null,
            'profession' => fake()->jobTitle(),
            'location' => fake()->randomElement(Registration::LOCATIONS),
            'memory' => null,
            'volunteer' => fake()->boolean(),
        ];
    }
}
