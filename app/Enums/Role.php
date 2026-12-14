<?php

namespace App\Enums;

enum Role: string
{
    /** Beheerder: alles van een leidinggevende + accountbeheer (IT-support of leidinggevende met adminrechten). */
    case Admin = 'admin';
    case Manager = 'manager';
    case Employee = 'employee';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Beheerder (admin)',
            self::Manager => 'Leidinggevende',
            self::Employee => 'Medewerker',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Admin => 'Alles van een leidinggevende, plus accounts en rollen beheren en verwijderen.',
            self::Manager => 'Roosters, verlof, medewerkers, loonstroken, locaties en berichten.',
            self::Employee => 'Eigen rooster, verlof, loonstroken en inbox.',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $r) => [$r->value => $r->label()])->all();
    }
}
