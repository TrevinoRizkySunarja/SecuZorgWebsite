<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function index(): View
    {
        return view('manager.locations.index', [
            'locations' => Location::withCount(['shifts as upcoming_shifts_count' => fn ($q) => $q->where('starts_at', '>', now())])
                ->orderByDesc('active')->orderBy('name')->get(),
            'colors' => Location::COLORS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $location = Location::create($this->validated($request) + ['active' => true]);

        Audit::log('location_saved', 'Locatie '.$location->name.' toegevoegd', $location);

        return back()->with('success', 'Locatie toegevoegd.');
    }

    public function edit(Location $location): View
    {
        return view('manager.locations.edit', ['location' => $location, 'colors' => Location::COLORS]);
    }

    public function update(Request $request, Location $location): RedirectResponse
    {
        $location->update($this->validated($request) + ['active' => $request->boolean('active')]);

        Audit::log('location_saved', 'Locatie '.$location->name.' gewijzigd', $location);

        return redirect()->route('manager.locations.index')->with('success', 'Locatie bijgewerkt.');
    }

    /** Alleen admins. Een locatie met diensten wordt niet verwijderd (historie), alleen gedeactiveerd. */
    public function destroy(Location $location): RedirectResponse
    {
        if ($location->shifts()->exists()) {
            return back()->withErrors(['location' => $location->name.' heeft diensten in het rooster en kan daarom niet worden verwijderd. Zet de locatie op inactief.']);
        }

        $name = $location->name;
        $location->delete();

        Audit::log('location_deleted', 'Locatie '.$name.' verwijderd');

        return redirect()->route('manager.locations.index')->with('success', 'Locatie '.$name.' verwijderd.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'client' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:160'],
            'city' => ['nullable', 'string', 'max:80'],
            'color' => ['required', Rule::in(array_keys(Location::COLORS))],
        ]);
    }
}
