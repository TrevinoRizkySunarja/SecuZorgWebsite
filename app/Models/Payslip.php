<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'year', 'month', 'gross_amount', 'net_amount', 'hours', 'file_path', 'file_hash', 'uploaded_by'])]
#[Hidden(['file_path', 'file_hash'])]
class Payslip extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'gross_amount' => 'encrypted',
            'net_amount' => 'encrypted',
            'hours' => 'decimal:2',
            'viewed_at' => 'datetime',
            'year' => 'integer',
            'month' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function periodLabel(): string
    {
        return ucfirst(Carbon::create($this->year, $this->month, 1)->locale('nl')->translatedFormat('F Y'));
    }

    public function downloadName(): string
    {
        return sprintf('Loonstrook-%04d-%02d.pdf', $this->year, $this->month);
    }

    public static function money(?string $amount): string
    {
        if ($amount === null || $amount === '') {
            return '—';
        }

        return '€ '.number_format((float) $amount, 2, ',', '.');
    }
}
