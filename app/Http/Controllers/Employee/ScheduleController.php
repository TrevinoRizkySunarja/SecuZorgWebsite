<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Shift;
use App\Support\Week;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function index(Request $request): View
    {
        $week = Week::fromRequest($request->query('week'));
        $user = $request->user();

        // Alleen eigen, gepubliceerde diensten (concepten van de planner zijn onzichtbaar).
        $shifts = $user->shifts()
            ->published()
            ->with('location')
            ->between($week->start, $week->end())
            ->orderBy('starts_at')
            ->get();

        $leaves = $user->leaveRequests()->active()->overlapping($week->start, $week->end())->get();

        return view('employee.schedule', [
            'week' => $week,
            'days' => collect($week->days())->map(fn ($day) => [
                'date' => $day,
                'shifts' => $shifts->filter(fn (Shift $s) => $s->starts_at->isSameDay($day))->values(),
                'leave' => $leaves->first(fn ($l) => $l->coversDay($day)),
            ]),
            'totalMinutes' => $shifts->sum(fn (Shift $s) => $s->netMinutes()),
            'contractHours' => $user->contract_hours,
        ]);
    }
}
