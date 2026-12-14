<?php

namespace App\Models;

use App\Enums\Role;
use Carbon\CarbonInterface;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

/**
 * 'role' en 'active' staan bewust NIET in $fillable (mass-assignment, OWASP A01/A08):
 * die worden alleen expliciet door een leidinggevende gezet.
 */
#[Fillable(['name', 'email', 'password', 'employee_number', 'job_title', 'phone', 'contract_hours', 'leave_hours_per_year'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'active' => 'boolean',
            'phone' => 'encrypted',
            'contract_hours' => 'integer',
            'leave_hours_per_year' => 'decimal:2',
        ];
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(Shift::class);
    }

    public function payslips(): HasMany
    {
        return $this->hasMany(Payslip::class);
    }

    /** Leidinggevende-rechten: leidinggevenden én admins. */
    public function isManager(): bool
    {
        return in_array($this->role, [Role::Manager, Role::Admin], true);
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function hasRole(string $role): bool
    {
        return match ($role) {
            'admin' => $this->isAdmin(),
            'manager' => $this->isManager(),
            'employee' => $this->isEmployee(),
            default => false,
        };
    }

    public function receivedMessages(): BelongsToMany
    {
        return $this->belongsToMany(Message::class, 'message_recipients')
            ->withPivot('read_at')
            ->withTimestamps();
    }

    public function unreadMessageCount(): int
    {
        return $this->receivedMessages()->wherePivotNull('read_at')->count();
    }

    public function scopeManagers(Builder $query): void
    {
        $query->whereIn('role', [Role::Manager->value, Role::Admin->value]);
    }

    public function isEmployee(): bool
    {
        return $this->role === Role::Employee;
    }

    public function scopeEmployees(Builder $query): void
    {
        $query->where('role', Role::Employee->value);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('active', true);
    }

    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->filter()
            ->reject(fn ($part) => in_array(Str::lower($part), ['van', 'de', 'der', 'den', 'het', 'ter', 'ten', "'t"], true))
            ->map(fn ($part) => Str::upper(Str::substr($part, 0, 1)))
            ->take(2)
            ->implode('') ?: '?';
    }

    public function firstName(): string
    {
        return Str::before($this->name, ' ');
    }

    /** Geplande netto-minuten (zonder pauze) die starten in [from, to). */
    public function plannedMinutesBetween(CarbonInterface $from, CarbonInterface $to, bool $publishedOnly = false): int
    {
        return $this->shifts()
            ->between($from, $to)
            ->when($publishedOnly, fn ($q) => $q->published())
            ->get()
            ->sum(fn (Shift $shift) => $shift->netMinutes());
    }
}
