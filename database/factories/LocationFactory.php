<?php

namespace Database\Factories;

use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Location>
 */
class LocationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Locatie '.fake()->city(),
            'client' => fake()->company(),
            'address' => fake()->streetAddress(),
            'city' => fake()->city(),
            'color' => fake()->randomElement(array_keys(Location::COLORS)),
            'active' => true,
        ];
    }
}
