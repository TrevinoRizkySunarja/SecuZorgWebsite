<?php

namespace Database\Factories;

use App\Models\Location;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Shift>
 */
class ShiftFactory extends Factory
{
    public function definition(): array
    {
        $start = now()->addDay()->setTime(7, 0);

        return [
            'user_id' => User::factory(),
            'location_id' => Location::factory(),
            'starts_at' => $start,
            'ends_at' => $start->copy()->addHours(8),
            'break_minutes' => 30,
            'post' => 'Receptie',
        ];
    }

    public function published(): static
    {
        return $this->state(fn () => ['published_at' => now()]);
    }
}
