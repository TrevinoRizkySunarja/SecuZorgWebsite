<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Alleen-toevoegen logboek (OWASP A09). Er is bewust geen update/delete in de app.
 */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public const LABELS = [
        'login' => 'Ingelogd',
        'login_failed' => 'Mislukte inlog',
        'logout' => 'Uitgelogd',
        'lockout' => 'Account tijdelijk geblokkeerd',
        'password_reset' => 'Wachtwoord gereset',
        'password_changed' => 'Wachtwoord gewijzigd',
        'employee_created' => 'Medewerker aangemaakt',
        'employee_updated' => 'Medewerker gewijzigd',
        'employee_deactivated' => 'Medewerker gedeactiveerd',
        'employee_activated' => 'Medewerker geactiveerd',
        'employees_imported' => 'Medewerkers geïmporteerd',
        'shift_created' => 'Dienst aangemaakt',
        'shift_updated' => 'Dienst gewijzigd',
        'shift_deleted' => 'Dienst verwijderd',
        'schedule_published' => 'Rooster gepubliceerd',
        'schedule_copied' => 'Rooster gekopieerd',
        'location_saved' => 'Locatie opgeslagen',
        'payslip_uploaded' => 'Loonstrook geüpload',
        'payslip_deleted' => 'Loonstrook verwijderd',
        'payslip_downloaded' => 'Loonstrook gedownload',
        'access_denied' => 'Toegang geweigerd',
        'account_created' => 'Account aangemaakt',
        'account_updated' => 'Account gewijzigd',
        'role_changed' => 'Rol gewijzigd',
        'account_deleted' => 'Account verwijderd',
        'location_deleted' => 'Locatie verwijderd',
        'message_sent' => 'Bericht verstuurd',
        'shift_moved' => 'Dienst verplaatst',
        'leave_requested' => 'Verlof aangevraagd',
        'leave_approved' => 'Verlof goedgekeurd',
        'leave_rejected' => 'Verlof afgewezen',
        'leave_cancelled' => 'Verlof ingetrokken',
    ];

    public function label(): string
    {
        return self::LABELS[$this->action] ?? $this->action;
    }

    public function isSecurityEvent(): bool
    {
        return in_array($this->action, ['login_failed', 'lockout', 'access_denied'], true);
    }
}
