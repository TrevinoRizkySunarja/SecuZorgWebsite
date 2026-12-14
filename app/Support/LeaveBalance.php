<?php

namespace App\Support;

use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Models\LeaveRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Verlofsaldo per kalenderjaar en berekening van verlofuren.
 *
 * Regels (aanpasbaar na feedback):
 * - Recht per jaar = ingesteld aantal uren, anders het wettelijk minimum: 4 × contracturen per week.
 * - Hele dag(en): (contracturen / 5) per werkdag ma–vr.
 * - Deel van een dag: het werkelijke aantal uren.
 * - Alleen vakantieverlof gaat van het saldo af.
 */
final class LeaveBalance
{
    public function __construct(
        public readonly float $entitlement,
        public readonly float $used,
        public readonly float $pending,
        public readonly int $year,
    ) {}

    public static function for(User $user, ?int $year = null, ?int $ignoreRequestId = null): self
    {
        $year ??= (int) now()->year;
        $from = CarbonImmutable::create($year, 1, 1);
        $to = $from->addYear();

        $requests = LeaveRequest::query()
            ->where('user_id', $user->id)
            ->where('type', LeaveType::Vacation->value)
            ->active()
            ->where('starts_at', '>=', $from)
            ->where('starts_at', '<', $to)
            ->when($ignoreRequestId, fn ($q) => $q->whereKeyNot($ignoreRequestId))
            ->get(['status', 'hours']);

        return new self(
            entitlement: self::entitlement($user),
            used: (float) $requests->where('status', LeaveStatus::Approved)->sum('hours'),
            pending: (float) $requests->where('status', LeaveStatus::Pending)->sum('hours'),
            year: $year,
        );
    }

    public static function entitlement(User $user): float
    {
        // Ruwe waarde: werkt ook als het model niet opnieuw uit de database is geladen.
        $custom = $user->getAttributes()['leave_hours_per_year'] ?? null;
        if ($custom !== null) {
            return (float) $custom;
        }

        return (float) (($user->contract_hours ?? 0) * 4);
    }

    public function remaining(): float
    {
        return round($this->entitlement - $this->used, 2);
    }

    /** Resterend als alle openstaande aanvragen ook worden goedgekeurd. */
    public function remainingAfterPending(): float
    {
        return round($this->entitlement - $this->used - $this->pending, 2);
    }

    public function usedPercentage(): int
    {
        return $this->entitlement > 0 ? (int) min(100, round($this->used / $this->entitlement * 100)) : 0;
    }

    public static function dailyHours(User $user): float
    {
        return round(($user->contract_hours ?? 40) / 5, 2);
    }

    /**
     * Ploegendienst (24/7): staan er al diensten in de periode, dan tellen die uren.
     * Anders (rooster nog niet gemaakt): werkdagen ma–vr × (contracturen / 5);
     * valt de periode alleen in het weekend, dan telt elke dag. De leidinggevende kan dit bij goedkeuren aanpassen.
     */
    public static function calculateHours(User $user, CarbonInterface $start, CarbonInterface $end, bool $allDay): float
    {
        if (! $allDay) {
            return round($start->diffInMinutes($end) / 60, 2);
        }

        $shiftMinutes = $user->shifts()
            ->overlapping($start, $end)
            ->get()
            ->sum(fn ($shift) => $shift->netMinutes());

        if ($shiftMinutes > 0) {
            return round($shiftMinutes / 60, 2);
        }

        $days = 0;
        $workdays = 0;
        for ($day = CarbonImmutable::instance($start); $day < $end; $day = $day->addDay()) {
            $days++;
            if (! $day->isWeekend()) {
                $workdays++;
            }
        }

        return round(($workdays ?: $days) * self::dailyHours($user), 2);
    }
}
