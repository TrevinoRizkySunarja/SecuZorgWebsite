<?php

namespace Database\Factories;

use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LeaveRequest>
 */
class LeaveRequestFactory extends Factory
{
    public function definition(): array
    {
        $start = now()->addWeeks(2)->startOfWeek()->startOfDay();

        return [
            'user_id' => User::factory(),
            'type' => LeaveType::Vacation,
            'starts_at' => $start,
            'ends_at' => $start->copy()->addDays(5),
            'all_day' => true,
            'hours' => 32,
            'reason' => 'Vakantie',
            'status' => LeaveStatus::Pending,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn () => ['status' => LeaveStatus::Approved, 'reviewed_at' => now()]);
    }
}
