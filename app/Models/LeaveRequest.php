<?php

namespace App\Models;

use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/** 'status', 'reviewed_*' en 'hours' zijn niet mass-assignable: alleen de server zet die. */
#[Fillable(['type', 'starts_at', 'ends_at', 'all_day', 'reason'])]
class LeaveRequest extends Model
{
    use HasFactory;

    protected $attributes = [
        'status' => 'pending',
    ];

    protected function casts(): array
    {
        return [
            'type' => LeaveType::class,
            'status' => LeaveStatus::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'all_day' => 'boolean',
            'hours' => 'decimal:2',
            'reason' => 'encrypted',
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scopeActive(Builder $query): void
    {
        $query->whereIn('status', [LeaveStatus::Pending->value, LeaveStatus::Approved->value]);
    }

    public function scopeApproved(Builder $query): void
    {
        $query->where('status', LeaveStatus::Approved->value);
    }

    public function scopePending(Builder $query): void
    {
        $query->where('status', LeaveStatus::Pending->value);
    }

    public function scopeOverlapping(Builder $query, CarbonInterface $from, CarbonInterface $to): void
    {
        $query->where('starts_at', '<', $to)->where('ends_at', '>', $from);
    }

    public function isPending(): bool
    {
        return $this->status === LeaveStatus::Pending;
    }

    public function isApproved(): bool
    {
        return $this->status === LeaveStatus::Approved;
    }

    /** Laatste dag (ends_at is exclusief bij hele dagen). */
    public function lastDay(): CarbonInterface
    {
        return $this->all_day ? $this->ends_at->copy()->subDay() : $this->ends_at;
    }

    public function coversDay(CarbonInterface $day): bool
    {
        return $this->starts_at < $day->copy()->endOfDay() && $this->ends_at > $day->copy()->startOfDay();
    }

    public function periodLabel(): string
    {
        return ucfirst($this->rawPeriodLabel());
    }

    private function rawPeriodLabel(): string
    {
        if ($this->all_day) {
            $first = $this->starts_at;
            $last = $this->lastDay();

            return $first->isSameDay($last)
                ? $first->translatedFormat('D j M Y').' (hele dag)'
                : $first->translatedFormat('D j M').' t/m '.$last->translatedFormat('D j M Y');
        }

        return $this->starts_at->translatedFormat('D j M Y').', '.$this->starts_at->format('H:i').' – '.$this->ends_at->format('H:i');
    }

    public function dayCount(): int
    {
        return $this->all_day ? (int) $this->starts_at->diffInDays($this->ends_at) : 1;
    }

    public static function formatHours(float|string|null $hours): string
    {
        $value = round((float) $hours, 2);

        return str_replace('.', ',', (string) (floor($value) == $value ? (int) $value : $value));
    }

    /** Diensten van deze medewerker die in de verlofperiode vallen. */
    public function conflictingShifts(): Collection
    {
        return Shift::query()
            ->with('location')
            ->where('user_id', $this->user_id)
            ->overlapping($this->starts_at, $this->ends_at)
            ->orderBy('starts_at')
            ->get();
    }
}
