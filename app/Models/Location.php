<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'client', 'address', 'city', 'color', 'active'])]
class Location extends Model
{
    use HasFactory;

    /** Vaste set kleuren, zodat er nooit vrije CSS-waarden uit de database in de pagina komen. */
    public const COLORS = [
        'blue' => 'Blauw',
        'green' => 'Groen',
        'amber' => 'Oker',
        'violet' => 'Violet',
        'rose' => 'Roze',
        'slate' => 'Grijs',
    ];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(Shift::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('active', true);
    }

    public function colorKey(): string
    {
        return array_key_exists($this->color, self::COLORS) ? $this->color : 'blue';
    }
}
