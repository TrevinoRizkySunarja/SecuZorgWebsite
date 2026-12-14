<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use App\Models\LeaveRequest;
use App\Models\Location;
use App\Models\Shift;
use App\Models\User;
use App\Support\Audit;
use App\Support\RosterStatus;
use App\Support\Week;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function index(Request $request): View
    {
        $week = Week::fromRequest($request->query('week'));
        $locationId = $request->integer('locatie') ?: null;

        $shifts = Shift::query()
            ->with(['user', 'location'])
            ->between($week->start, $week->end())
            ->when($locationId, fn ($q) => $q->where('location_id', $locationId))
            ->orderBy('starts_at')
            ->get();

        $employees = User::employees()->active()->orderBy('name')->get();
        $byUser = $shifts->groupBy(fn (Shift $s) => $s->user_id ?? 0);

        // Goedgekeurd en aangevraagd verlof in deze week, zichtbaar in het raster.
        $leaves = LeaveRequest::query()
            ->active()
            ->overlapping($week->start, $week->end())
            ->get()
            ->groupBy('user_id');

        // Medewerkers met diensten deze week bovenaan, daarna de rest (sorteren op rooster).
        $rows = $employees
            ->map(fn (User $u) => [
                'user' => $u,
                'shifts' => $byUser->get($u->id, collect()),
                'minutes' => $byUser->get($u->id, collect())->sum(fn (Shift $s) => $s->netMinutes()),
                'leaves' => $leaves->get($u->id, collect()),
            ])
            ->sortBy([
                fn ($a, $b) => ($b['minutes'] > 0) <=> ($a['minutes'] > 0),
                fn ($a, $b) => strcasecmp($a['user']->name, $b['user']->name),
            ])
            ->values();

        return view('manager.schedule.index', [
            'week' => $week,
            'days' => $week->days(),
            'rows' => $rows,
            'openShifts' => $byUser->get(0, collect()),
            'locations' => Location::orderBy('name')->get(),
            'locationId' => $locationId,
            'draftCount' => $shifts->whereNull('published_at')->count(),
            'totalMinutes' => $shifts->sum(fn (Shift $s) => $s->netMinutes()),
            'shiftCount' => $shifts->count(),
        ]);
    }

    /**
     * Dag-tijdlijn per halfuur voor drag & drop. Venster: 00:00 tot 08:00 de volgende ochtend,
     * zodat nachtdiensten volledig zichtbaar zijn.
     */
    public function day(Request $request): View
    {
        // Ongeldige invoer in de URL → vandaag (nooit een foutpagina).
        $raw = (string) $request->query('datum');
        $day = preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw) && checkdate((int) substr($raw, 5, 2), (int) substr($raw, 8, 2), (int) substr($raw, 0, 4))
            ? CarbonImmutable::createFromFormat('!Y-m-d', $raw)
            : CarbonImmutable::today();
        if ($day->year < 2020 || $day->year > 2099) {
            $day = CarbonImmutable::today();
        }

        $windowStart = $day;
        $windowEnd = $day->addDay()->setTime(8, 0);
        $locationId = $request->integer('locatie') ?: null;

        $shifts = Shift::query()
            ->with(['user', 'location'])
            ->overlapping($windowStart, $windowEnd)
            ->when($locationId, fn ($q) => $q->where('location_id', $locationId))
            ->orderBy('starts_at')
            ->get();

        $leaves = LeaveRequest::query()->active()->overlapping($windowStart, $windowEnd)->get()->groupBy('user_id');
        $byUser = $shifts->groupBy(fn (Shift $s) => $s->user_id ?? 0);

        $rows = User::employees()->active()->orderBy('name')->get()
            ->map(fn (User $u) => [
                'user' => $u,
                'shifts' => $byUser->get($u->id, collect()),
                'leaves' => $leaves->get($u->id, collect()),
            ])
            ->sortBy([
                fn ($a, $b) => $b['shifts']->isNotEmpty() <=> $a['shifts']->isNotEmpty(),
                fn ($a, $b) => ($a['shifts']->first()?->starts_at?->getTimestamp() ?? PHP_INT_MAX) <=> ($b['shifts']->first()?->starts_at?->getTimestamp() ?? PHP_INT_MAX),
                fn ($a, $b) => strcasecmp($a['user']->name, $b['user']->name),
            ])
            ->values();

        return view('manager.schedule.day', [
            'day' => $day,
            'windowStart' => $windowStart,
            'slots' => (int) ($windowStart->diffInMinutes($windowEnd) / 30),
            'rows' => $rows,
            'openShifts' => $byUser->get(0, collect()),
            'locations' => Location::orderBy('name')->get(),
            'locationId' => $locationId,
            'week' => Week::containing($day),
        ]);
    }

    public function publish(Request $request): RedirectResponse
    {
        $week = Week::fromRequest($request->input('week'));

        $count = Shift::between($week->start, $week->end())
            ->whereNull('published_at')
            ->update(['published_at' => now()]);

        Audit::log('schedule_published', "Week {$week->number()} gepubliceerd ({$count} diensten)");

        return redirect()->route('manager.schedule.index', ['week' => $week->key()])
            ->with('success', $count > 0
                ? "{$count} dienst(en) gepubliceerd. Medewerkers zien ze nu in hun rooster."
                : 'Alles in deze week was al gepubliceerd.');
    }

    /** Kopieert de diensten van vorige week als concept naar deze week (slaat dubbele boekingen over). */
    public function copyPreviousWeek(Request $request): RedirectResponse
    {
        $week = Week::fromRequest($request->input('week'));
        $previous = $week->previous();

        $source = Shift::between($previous->start, $previous->end())->get();
        $created = 0;
        $skipped = 0;

        DB::transaction(function () use ($source, &$created, &$skipped, $request) {
            foreach ($source as $shift) {
                $start = $shift->starts_at->copy()->addWeek();
                $end = $shift->ends_at->copy()->addWeek();

                $userId = $shift->user_id;
                if ($userId && (! User::whereKey($userId)->where('active', true)->exists()
                    || Shift::where('user_id', $userId)->overlapping($start, $end)->exists()
                    || LeaveRequest::where('user_id', $userId)->approved()->overlapping($start, $end)->exists())) {
                    $skipped++;

                    continue;
                }

                $copy = new Shift($shift->only(['user_id', 'location_id', 'break_minutes', 'post', 'notes']));
                $copy->starts_at = $start;
                $copy->ends_at = $end;
                $copy->created_by = $request->user()->id;
                $copy->save();
                $created++;
            }
        });

        Audit::log('schedule_copied', "Week {$previous->number()} gekopieerd naar week {$week->number()} ({$created} diensten)");

        return redirect()->route('manager.schedule.index', ['week' => $week->key()])
            ->with('success', "{$created} dienst(en) als concept gekopieerd van week {$previous->number()}."
                .($skipped ? " {$skipped} overgeslagen (overlap, verlof of medewerker inactief)." : ''));
    }
}
