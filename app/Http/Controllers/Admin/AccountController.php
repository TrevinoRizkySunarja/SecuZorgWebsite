<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Accountbeheer voor admins: alle rollen aanmaken, wijzigen en verwijderen.
 * Beschermingen: niet je eigen rol/status wijzigen of jezelf verwijderen, en er blijft altijd minimaal één actieve admin.
 */
class AccountController extends Controller
{
    public function index(Request $request): View
    {
        $role = Role::tryFrom((string) $request->query('rol'));
        $status = in_array($request->query('status'), ['actief', 'inactief'], true) ? $request->query('status') : null;
        $search = Str::limit(trim((string) $request->query('zoek')), 80, '');

        $accounts = User::query()
            ->when($role, fn ($q) => $q->where('role', $role->value))
            ->when($status === 'actief', fn ($q) => $q->where('active', true))
            ->when($status === 'inactief', fn ($q) => $q->where('active', false))
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $search).'%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('employee_number', 'like', $like));
            })
            ->orderByRaw("case role when 'admin' then 0 when 'manager' then 1 else 2 end")
            ->orderBy('name')
            ->paginate(30)
            ->withQueryString();

        return view('admin.accounts.index', [
            'accounts' => $accounts,
            'role' => $role?->value,
            'status' => $status,
            'search' => $search,
            'roles' => Role::options(),
            'counts' => User::query()->selectRaw('role, count(*) as total')->groupBy('role')->pluck('total', 'role'),
        ]);
    }

    public function create(): View
    {
        return view('admin.accounts.form', ['account' => new User(['contract_hours' => 32]), 'roles' => Role::cases()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $account = new User(collect($data)->except(['role', 'active'])->all());
        $account->password = Str::password(40);
        $account->forceFill(['role' => Role::from($data['role']), 'active' => true, 'email_verified_at' => now()])->save();

        Audit::log('account_created', 'Account '.$account->name.' aangemaakt als '.$account->role->label(), $account);

        if ($request->boolean('send_invite')) {
            Password::sendResetLink(['email' => $account->email]);
        }

        return redirect()->route('admin.accounts.index')->with('success', 'Account voor '.$account->name.' aangemaakt'.($request->boolean('send_invite') ? ' en uitnodiging verstuurd.' : '.'));
    }

    public function edit(User $account): View
    {
        return view('admin.accounts.form', ['account' => $account, 'roles' => Role::cases()]);
    }

    public function update(Request $request, User $account): RedirectResponse
    {
        $data = $this->validated($request, $account);
        $newRole = Role::from($data['role']);
        $newActive = $request->boolean('active');
        $isSelf = $account->is($request->user());

        if ($isSelf && ($newRole !== $account->role || ! $newActive)) {
            throw ValidationException::withMessages(['role' => 'Je kunt je eigen rol of status niet wijzigen. Vraag een andere admin.']);
        }

        if ($account->isAdmin() && ($newRole !== Role::Admin || ! $newActive)) {
            $this->ensureAnotherAdmin($account);
        }

        $oldRole = $account->role;
        $account->fill(collect($data)->except(['role', 'active'])->all());
        $account->forceFill(['role' => $newRole, 'active' => $newActive])->save();

        if (! $newActive) {
            $account->shifts()->where('starts_at', '>', now())->update(['user_id' => null]);
        }

        Audit::log($oldRole !== $newRole ? 'role_changed' : 'account_updated',
            'Account '.$account->name.' gewijzigd'.($oldRole !== $newRole ? ': rol '.$oldRole->label().' → '.$newRole->label() : ''), $account);

        return redirect()->route('admin.accounts.index')->with('success', 'Account van '.$account->name.' bijgewerkt.');
    }

    /**
     * Definitief verwijderen (bijv. AVG-verzoek). Vereist recente wachtwoordbevestiging (password.confirm).
     * Diensten worden open diensten; loonstroken, verlof en inbox van deze persoon worden verwijderd.
     */
    public function destroy(Request $request, User $account): RedirectResponse
    {
        abort_if($account->is($request->user()), 422, 'Je kunt je eigen account niet verwijderen.');

        if ($account->isAdmin()) {
            $this->ensureAnotherAdmin($account);
        }

        $request->validate(['confirm_name' => ['required', Rule::in([$account->name])]], [
            'confirm_name.in' => 'Typ de naam precies over om het verwijderen te bevestigen.',
            'confirm_name.required' => 'Typ de naam over om het verwijderen te bevestigen.',
        ]);

        $name = $account->name;
        $files = $account->payslips()->pluck('file_path')->all();

        DB::transaction(function () use ($account) {
            $account->shifts()->update(['user_id' => null]);
            $account->delete();
        });

        Storage::disk('local')->delete($files);

        Audit::log('account_deleted', 'Account '.$name.' definitief verwijderd ('.count($files).' loonstrook-bestanden verwijderd)');

        return redirect()->route('admin.accounts.index')->with('success', 'Account van '.$name.' is definitief verwijderd.');
    }

    public function invite(User $account): RedirectResponse
    {
        abort_unless($account->active, 422);
        Password::sendResetLink(['email' => $account->email]);

        return back()->with('success', 'Uitnodiging verstuurd naar '.$account->email.'.');
    }

    private function ensureAnotherAdmin(User $account): void
    {
        $others = User::query()->where('role', Role::Admin->value)->where('active', true)->whereKeyNot($account->id)->count();

        if ($others === 0) {
            throw ValidationException::withMessages(['role' => 'Er moet altijd minimaal één actieve admin overblijven.']);
        }
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?User $account = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:160', Rule::unique('users', 'email')->ignore($account?->id)],
            'role' => ['required', Rule::enum(Role::class)],
            'employee_number' => ['nullable', 'string', 'max:30', 'regex:/^[A-Za-z0-9\-_.]+$/', Rule::unique('users', 'employee_number')->ignore($account?->id)],
            'job_title' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+\-\s()]{6,40}$/'],
            'contract_hours' => ['nullable', 'integer', 'min:0', 'max:60'],
            'leave_hours_per_year' => ['nullable', 'numeric', 'min:0', 'max:1000'],
        ], [
            'employee_number.regex' => 'Gebruik alleen letters, cijfers, punt, streepje of underscore.',
            'phone.regex' => 'Vul een geldig telefoonnummer in.',
        ], ['role' => 'rol']);
    }
}
