<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** Interne portaalberichten (inbox). sender_id wordt altijd door de server gezet. */
#[Fillable(['subject', 'body', 'important', 'parent_id'])]
class Message extends Model
{
    protected function casts(): array
    {
        return [
            'body' => 'encrypted',
            'important' => 'boolean',
        ];
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function recipients(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'message_recipients')
            ->withPivot('read_at')
            ->withTimestamps();
    }

    public function isRecipient(User $user): bool
    {
        return $this->recipients()->whereKey($user->id)->exists();
    }

    public function excerpt(int $length = 110): string
    {
        return Str::limit(preg_replace('/\s+/', ' ', $this->body) ?? '', $length);
    }
}
