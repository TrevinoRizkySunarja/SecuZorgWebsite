<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'location_id', 'starts_at', 'ends_at', 'break_minutes', 'post', 'notes'])]
class Shift extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'published_at' => 'datetime',
            'break_minutes' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function scopePublished(Builder $query): void
    {
        $query->whereNotNull('published_at');
    }

    public function scopeBetween(Builder $query, CarbonInterface $from, CarbonInterface $to): void
    {
        $query->where('starts_at', '>=', $from)->where('starts_at', '<', $to);
    }

    /** Diensten die het tijdvak [from, to) overlappen. */
    public function scopeOverlapping(Builder $query, CarbonInterface $from, CarbonInterface $to): void
    {
        $query->where('starts_at', '<', $to)->where('ends_at', '>', $from);
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null;
    }

    public function isOpen(): bool
    {
        return $this->user_id === null;
    }

    public function isNow(): bool
    {
        return now()->between($this->starts_at, $this->ends_at);
    }

    public function netMinutes(): int
    {
        return max(0, (int) $this->starts_at->diffInMinutes($this->ends_at) - $this->break_minutes);
    }

    public function netHours(): float
    {
        return round($this->netMinutes() / 60, 2);
    }

    public function timeRange(): string
    {
        return $this->starts_at->format('H:i').' – '.$this->ends_at->format('H:i');
    }

    public function crossesMidnight(): bool
    {
        return ! $this->starts_at->isSameDay($this->ends_at);
    }
}
