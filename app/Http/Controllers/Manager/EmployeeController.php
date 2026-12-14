<?php

namespace App\Http\Controllers\Manager;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Audit;
use App\Support\RosterStatus;
use App\Support\Week;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $sort = array_key_exists((string) $request->query('sorteer'), RosterStatus::SORTS) ? $request->query('sorteer') : 'rooster';
        $status = in_array($request->query('status'), ['actief', 'inactief', 'alle'], true) ? $request->query('status') : 'actief';
        $search = Str::limit(trim((string) $request->query('zoek')), 80, '');
        $highlight = collect(session('imported_ids', []))->map(fn ($id) => (int) $id)->all();

        $users = User::query()
            ->employees()
            ->when($status === 'actief', fn ($q) => $q->where('active', true))
            ->when($status === 'inactief', fn ($q) => $q->where('active', false))
            ->when($search !== '', function ($q) use ($search) {
                // Parameter binding: geen SQL-injectie mogelijk (OWASP A03/A05).
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $search).'%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('employee_number', 'like', $like)
                    ->orWhere('job_title', 'like', $like));
            })
            ->get();

        $users = RosterStatus::sort(RosterStatus::annotate($users), $sort);

        // Vers geïmporteerde medewerkers bovenaan zodat de leidinggevende ze direct ziet.
        if ($highlight) {
            [$fresh, $rest] = $users->partition(fn (User $u) => in_array($u->id, $highlight, true));
            $users = $fresh->concat($rest)->values();
        }

        $perPage = 25;
        $page = max(1, (int) $request->query('page', 1));
        $paginator = new LengthAwarePaginator(
            $users->forPage($page, $perPage)->values(),
            $users->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('manager.employees.index', [
            'employees' => $paginator,
            'sort' => $sort,
            'status' => $status,
            'search' => $search,
            'sorts' => RosterStatus::SORTS,
            'highlight' => $highlight,
            'counts' => [
                'now' => $users->filter(fn ($u) => $u->roster_now)->count(),
                'week' => $users->filter(fn ($u) => $u->roster_week_minutes > 0)->count(),
                'none' => $users->filter(fn ($u) => ! $u->roster_now && ! $u->roster_next)->count(),
            ],
        ]);
    }

    public function show(User $employee): View
    {
        $this->ensureEmployee($employee);

        $week = Week::current();

        return view('manager.employees.show', [
            'employee' => $employee,
            'upcoming' => $employee->shifts()->with('location')->where('ends_at', '>', now())->orderBy('starts_at')->limit(10)->get(),
            'weekMinutes' => $employee->plannedMinutesBetween($week->start, $week->end()),
            'payslips' => $employee->payslips()->orderByDesc('year')->orderByDesc('month')->limit(12)->get(),
            'leaveBalance' => \App\Support\LeaveBalance::for($employee),
            'leaves' => $employee->leaveRequests()->orderByDesc('starts_at')->limit(5)->get(),
        ]);
    }

    public function create(): View
    {
        return view('manager.employees.form', ['employee' => new User(['contract_hours' => 32])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $employee = new User($data);
        // Willekeurig onbruikbaar wachtwoord: de medewerker stelt zelf een wachtwoord in via de uitnodigingslink.
        $employee->password = Str::password(40);
        $employee->forceFill(['role' => Role::Employee, 'active' => true, 'email_verified_at' => now()])->save();

        Audit::log('employee_created', 'Medewerker '.$employee->name.' aangemaakt', $employee);

        if ($request->boolean('send_invite')) {
            Password::sendResetLink(['email' => $employee->email]);
        }

        return redirect()->route('manager.employees.show', $employee)->with('success', $request->boolean('send_invite')
            ? 'Medewerker aangemaakt. Er is een uitnodiging verstuurd om een wachtwoord in te stellen.'
            : 'Medewerker aangemaakt.');
    }

    public function edit(User $employee): View
    {
        $this->ensureEmployee($employee);

        return view('manager.employees.form', ['employee' => $employee]);
    }

    public function update(Request $request, User $employee): RedirectResponse
    {
        $this->ensureEmployee($employee);

        $employee->update($this->validated($request, $employee));

        Audit::log('employee_updated', 'Gegevens van '.$employee->name.' gewijzigd', $employee);

        return redirect()->route('manager.employees.show', $employee)->with('success', 'Wijzigingen opgeslagen.');
    }

    /** Deactiveren i.p.v. verwijderen: historie (diensten, loonstroken) blijft bewaard. */
    public function toggle(User $employee): RedirectResponse
    {
        $this->ensureEmployee($employee);

        $employee->forceFill(['active' => ! $employee->active])->save();

        if (! $employee->active) {
            // Openstaande toekomstige diensten worden open diensten.
            $employee->shifts()->where('starts_at', '>', now())->update(['user_id' => null]);
        }

        Audit::log($employee->active ? 'employee_activated' : 'employee_deactivated', $employee->name.' '.($employee->active ? 'geactiveerd' : 'gedeactiveerd'), $employee);

        return back()->with('success', $employee->active
            ? $employee->name.' is weer actief.'
            : $employee->name.' is gedeactiveerd en kan niet meer inloggen. Toekomstige diensten staan nu open.');
    }

    public function invite(User $employee): RedirectResponse
    {
        $this->ensureEmployee($employee);
        abort_unless($employee->active, 422, 'Medewerker is niet actief.');

        Password::sendResetLink(['email' => $employee->email]);

        return back()->with('success', 'Uitnodiging verstuurd naar '.$employee->email.'.');
    }

    private function ensureEmployee(User $user): void
    {
        // Leidinggevenden zijn niet via deze schermen te wijzigen (voorkomt privilege-misbruik).
        abort_unless($user->isEmployee(), 404);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?User $employee = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:160', Rule::unique('users', 'email')->ignore($employee?->id)],
            'employee_number' => ['nullable', 'string', 'max:30', 'regex:/^[A-Za-z0-9\-_.]+$/', Rule::unique('users', 'employee_number')->ignore($employee?->id)],
            'job_title' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+\-\s()]{6,40}$/'],
            'contract_hours' => ['nullable', 'integer', 'min:0', 'max:60'],
            'leave_hours_per_year' => ['nullable', 'numeric', 'min:0', 'max:1000'],
        ], [
            'employee_number.regex' => 'Gebruik alleen letters, cijfers, punt, streepje of underscore.',
            'phone.regex' => 'Vul een geldig telefoonnummer in.',
        ]);
    }
}
