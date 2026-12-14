<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Throwable;

/**
 * Centrale plek voor het audit-logboek (OWASP A09: logging & monitoring).
 * Logt nooit wachtwoorden, tokens of bestandsinhoud.
 */
class Audit
{
    public static function log(string $action, string $description, ?Model $subject = null, ?int $userId = null): void
    {
        try {
            $request = request();

            AuditLog::create([
                'user_id' => $userId ?? auth()->id(),
                'action' => $action,
                'description' => Str::limit(self::clean($description), 250),
                'subject_type' => $subject ? $subject::class : null,
                'subject_id' => $subject?->getKey(),
                'ip_address' => $request?->ip(),
                'user_agent' => Str::limit((string) $request?->userAgent(), 250, ''),
            ]);
        } catch (Throwable $e) {
            // Logging mag de applicatie nooit laten crashen; val terug op het bestandslog.
            report($e);
        }
    }

    /** Verwijder regeleinden/controletekens zodat niemand nep-logregels kan injecteren. */
    private static function clean(string $value): string
    {
        return trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $value) ?? '');
    }
}
