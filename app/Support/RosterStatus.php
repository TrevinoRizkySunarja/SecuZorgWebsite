<?php

namespace App\Support;

use App\Models\Shift;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Berekent per medewerker de roosterstatus (nu in dienst, volgende dienst, uren deze week)
 * en sorteert medewerkers op basis van het actuele rooster.
 */
final class RosterStatus
{
    public const SORTS = [
        'rooster' => 'Rooster (nu in dienst eerst)',
        'uren' => 'Ingeroosterde uren deze week',
        'naam' => 'Naam (A–Z)',
        'nummer' => 'Personeelsnummer',
        'recent' => 'Laatst toegevoegd',
    ];

    /**
     * Voegt aan elke user de dynamische velden roster_now, roster_next, roster_week_minutes toe.
     *
     * @param  Collection<int, User>  $users
     * @return Collection<int, User>
     */
    public static function annotate(Collection $users): Collection
    {
        if ($users->isEmpty()) {
            return $users;
        }

        $now = CarbonImmutable::now();
        $week = Week::current();

        // Eén query voor alle relevante diensten: lopend, rest van deze week en de komende 60 dagen.
        $shifts = Shift::query()
            ->with('location')
            ->whereIn('user_id', $users->pluck('id'))
            ->where('ends_at', '>', $week->start)
            ->where('starts_at', '<', $now->addDays(60))
            ->orderBy('starts_at')
            ->get()
            ->groupBy('user_id');

        $leaveNow = \App\Models\LeaveRequest::query()
            ->approved()
            ->whereIn('user_id', $users->pluck('id'))
            ->where('starts_at', '<=', $now)
            ->where('ends_at', '>', $now)
            ->get()
            ->keyBy('user_id');

        return $users->each(function (User $user) use ($shifts, $now, $week, $leaveNow) {
            $user->setAttribute('roster_leave', $leaveNow->get($user->id));

            /** @var Collection<int, Shift> $own */
            $own = $shifts->get($user->id, collect());

            $user->setAttribute('roster_now', $own->first(fn (Shift $s) => $s->starts_at <= $now && $s->ends_at > $now));
            $user->setAttribute('roster_next', $own->first(fn (Shift $s) => $s->starts_at > $now));
            $user->setAttribute('roster_week_minutes', $own
                ->filter(fn (Shift $s) => $s->starts_at >= $week->start && $s->starts_at < $week->end())
                ->sum(fn (Shift $s) => $s->netMinutes()));
        });
    }

    /**
     * @param  Collection<int, User>  $users  (moet al geannoteerd zijn)
     * @return Collection<int, User>
     */
    public static function sort(Collection $users, string $sort): Collection
    {
        return match ($sort) {
            'uren' => $users->sortBy([
                fn (User $a, User $b) => $b->roster_week_minutes <=> $a->roster_week_minutes,
                fn (User $a, User $b) => strcasecmp($a->name, $b->name),
            ])->values(),
            'naam' => $users->sortBy(fn (User $u) => mb_strtolower($u->name))->values(),
            'nummer' => $users->sortBy(fn (User $u) => (string) $u->employee_number, SORT_NATURAL)->values(),
            'recent' => $users->sortByDesc('created_at')->values(),
            default => $users->sortBy([
                // 1. nu in dienst, 2. eerstvolgende dienst het snelst, 3. geen dienst gepland
                fn (User $a, User $b) => self::rank($a) <=> self::rank($b),
                fn (User $a, User $b) => self::nextTimestamp($a) <=> self::nextTimestamp($b),
                fn (User $a, User $b) => strcasecmp($a->name, $b->name),
            ])->values(),
        };
    }

    private static function rank(User $user): int
    {
        return match (true) {
            ! $user->active => 3,
            $user->roster_now !== null => 0,
            $user->roster_leave !== null => 2,
            $user->roster_next !== null => 1,
            default => 2,
        };
    }

    private static function nextTimestamp(User $user): int
    {
        return $user->roster_now?->ends_at->getTimestamp()
            ?? $user->roster_next?->starts_at->getTimestamp()
            ?? PHP_INT_MAX;
    }
}
