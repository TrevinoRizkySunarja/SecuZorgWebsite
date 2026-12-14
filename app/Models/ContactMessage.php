<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'organisation', 'email', 'phone', 'subject', 'message', 'ip_address'])]
class ContactMessage extends Model
{
    public const SUBJECTS = [
        'advies' => 'Adviesgesprek aanvragen',
        'offerte' => 'Offerte beveiliging',
        'training' => 'Training & opleiding',
        'werken' => 'Werken bij SecuZorg',
        'overig' => 'Overige vraag',
    ];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function subjectLabel(): string
    {
        return self::SUBJECTS[$this->subject] ?? $this->subject;
    }
}
