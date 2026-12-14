<?php

namespace App\Enums;

enum LeaveType: string
{
    case Vacation = 'vakantie';
    case Special = 'bijzonder';
    case Medical = 'arts';
    case Compensation = 'compensatie';
    case Parental = 'ouderschap';
    case Unpaid = 'onbetaald';

    public function label(): string
    {
        return match ($this) {
            self::Vacation => 'Vakantieverlof',
            self::Special => 'Bijzonder verlof',
            self::Medical => 'Arts / tandarts',
            self::Compensation => 'Tijd voor tijd',
            self::Parental => 'Ouderschapsverlof',
            self::Unpaid => 'Onbetaald verlof',
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::Vacation => 'Gaat af van je verlofsaldo.',
            self::Special => 'Bijv. huwelijk, verhuizing, overlijden in de familie. Reden verplicht.',
            self::Medical => 'Kort verzuim voor een afspraak die niet buiten werktijd kan.',
            self::Compensation => 'Opnemen van eerder gemaakte overuren.',
            self::Parental => 'Volgens je afspraken over ouderschapsverlof.',
            self::Unpaid => 'Wordt niet uitbetaald. Reden verplicht.',
        };
    }

    /** Alleen vakantieverlof gaat af van het jaarlijkse saldo. */
    public function deductsBalance(): bool
    {
        return $this === self::Vacation;
    }

    public function requiresReason(): bool
    {
        return in_array($this, [self::Special, self::Unpaid], true);
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $t) => [$t->value => $t->label()])->all();
    }
}
