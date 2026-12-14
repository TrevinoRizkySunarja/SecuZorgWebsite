<?php

namespace App\Enums;

enum LeaveStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'In behandeling',
            self::Approved => 'Goedgekeurd',
            self::Rejected => 'Afgewezen',
            self::Cancelled => 'Ingetrokken',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-50 text-amber-800',
            self::Approved => 'bg-care-50 text-care-700',
            self::Rejected => 'bg-red-50 text-red-800',
            self::Cancelled => 'bg-ink-100 text-ink-600',
        };
    }

    /** Telt mee voor overlap-controle en rooster. */
    public function isActive(): bool
    {
        return in_array($this, [self::Pending, self::Approved], true);
    }
}
