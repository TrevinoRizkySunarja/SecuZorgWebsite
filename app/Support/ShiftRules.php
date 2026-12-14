<?php

namespace App\Support;

use App\Models\LeaveRequest;
use App\Models\Shift;
use App\Models\User;
use Carbon\CarbonInterface;

/**
 * Eén plek voor de planningsregels, gebruikt door het dienstformulier én drag & drop.
 * Geeft een lijst met problemen terug als [veld => melding] (leeg = in orde).
 */
final class ShiftRules
{
    public const MAX_MINUTES = 16 * 60;

    public const SLOT_MINUTES = 30;

    /** @return array<string, string> veld => melding */
    public static function problems(?int $userId, CarbonInterface $start, CarbonInterface $end, int $breakMinutes, ?Shift $ignore = null): array
    {
        $problems = [];
        $minutes = (int) $start->diffInMinutes($end, false);

        if ($minutes < self::SLOT_MINUTES) {
            $problems['end_time'] = 'Een dienst duurt minimaal een halfuur.';
        }

        if ($minutes > self::MAX_MINUTES) {
            $problems['end_time'] = 'Een dienst mag maximaal 16 uur duren.';
        }

        if ($breakMinutes >= $minutes) {
            $problems['break_minutes'] = 'De pauze is langer dan de dienst.';
        }

        if (! self::onSlot($start) || ! self::onSlot($end)) {
            $problems['start_time'] = 'Begin- en eindtijd moeten op een heel of half uur vallen (bijv. 07:00 of 07:30).';
        }

        if ($userId !== null) {
            $user = User::find($userId);

            if (! $user || ! $user->isEmployee() || ! $user->active) {
                $problems['user_id'] = 'Deze medewerker kan niet worden ingeroosterd (niet actief).';

                return $problems;
            }

            $overlap = Shift::query()
                ->with('location')
                ->where('user_id', $userId)
                ->overlapping($start, $end)
                ->when($ignore, fn ($q) => $q->whereKeyNot($ignore->id))
                ->first();

            if ($overlap) {
                $problems['user_id'] = "{$user->firstName()} staat al ingeroosterd op {$overlap->starts_at->translatedFormat('l j F')} van {$overlap->timeRange()} ({$overlap->location->name}).";
            }

            $leave = LeaveRequest::where('user_id', $userId)->approved()->overlapping($start, $end)->first();
            if ($leave) {
                $problems['leave'] = "{$user->firstName()} heeft goedgekeurd verlof: {$leave->periodLabel()}.";
            }
        }

        return $problems;
    }

    public static function onSlot(CarbonInterface $time): bool
    {
        return $time->second === 0 && $time->minute % self::SLOT_MINUTES === 0;
    }
}
