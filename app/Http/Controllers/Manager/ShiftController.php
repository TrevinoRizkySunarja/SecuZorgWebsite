<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Http\Requests\ShiftRequest;
use App\Models\Location;
use App\Models\Shift;
use App\Models\User;
use App\Support\Audit;
use App\Support\Week;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShiftController extends Controller
{
    public function create(Request $request): View
    {
        $raw = (string) $request->query('datum');
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw) && checkdate((int) substr($raw, 5, 2), (int) substr($raw, 8, 2), (int) substr($raw, 0, 4))
            ? \Carbon\Carbon::createFromFormat('!Y-m-d', $raw)
            : now()->addDay();

        $shift = new Shift([
            'user_id' => $request->integer('medewerker') ?: null,
            'location_id' => Location::active()->orderBy('name')->value('id'),
            'break_minutes' => 30,
        ]);
        $shift->starts_at = $date->copy()->setTime(7, 0);
        $shift->ends_at = $date->copy()->setTime(15, 0);

        return view('manager.shifts.form', $this->formData($shift));
    }

    public function store(ShiftRequest $request): RedirectResponse
    {
        $shift = new Shift($request->shiftData());
        $shift->created_by = $request->user()->id;
        $shift->published_at = $request->boolean('publish') ? now() : null;
        $shift->save();

        Audit::log('shift_created', $this->describe($shift), $shift);

        return $this->backToWeek($shift, 'Dienst toegevoegd'.($shift->isPublished() ? ' en gepubliceerd.' : ' als concept.'));
    }

    public function edit(Shift $shift): View
    {
        return view('manager.shifts.form', $this->formData($shift));
    }

    public function update(ShiftRequest $request, Shift $shift): RedirectResponse
    {
        $shift->fill($request->shiftData());
        if ($request->boolean('publish') && ! $shift->isPublished()) {
            $shift->published_at = now();
        }
        $shift->save();

        Audit::log('shift_updated', $this->describe($shift), $shift);

        return $this->backToWeek($shift, 'Dienst bijgewerkt.');
    }

    public function destroy(Shift $shift): RedirectResponse
    {
        $description = $this->describe($shift);
        $week = Week::containing($shift->starts_at);
        $shift->delete();

        Audit::log('shift_deleted', $description);

        return redirect()->route('manager.schedule.index', ['week' => $week->key()])->with('success', 'Dienst verwijderd.');
    }

    /** @return array<string, mixed> */
    private function formData(Shift $shift): array
    {
        return [
            'shift' => $shift,
            'employees' => User::employees()->active()->orderBy('name')->get(['id', 'name', 'employee_number']),
            'locations' => Location::where('active', true)->orWhere('id', $shift->location_id)->orderBy('name')->get(),
            'posts' => ['Receptie', 'Surveillance', 'Toegangscontrole', 'Afdeling GGZ', 'Spoedeisende hulp', 'Nachtronde', 'Cameratoezicht'],
        ];
    }

    private function backToWeek(Shift $shift, string $message): RedirectResponse
    {
        return redirect()
            ->route('manager.schedule.index', ['week' => Week::containing($shift->starts_at)->key()])
            ->with('success', $message);
    }

    private function describe(Shift $shift): string
    {
        $shift->loadMissing(['user', 'location']);

        return sprintf('%s %s %s, %s',
            $shift->user?->name ?? 'Open dienst',
            $shift->starts_at->format('d-m-Y'),
            $shift->timeRange(),
            $shift->location?->name
        );
    }
}
