<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuestionnaireLink extends Model
{
    protected $fillable = [
        'evaluation_item_id',
        'token',
        'expires_at',
        'sent_at',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'sent_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(EvaluationItem::class, 'evaluation_item_id');
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function isSubmitted(): bool
    {
        return $this->submitted_at !== null;
    }

    public function canBeAnswered(): bool
    {
        return ! $this->isSubmitted() && ! $this->isExpired();
    }

    public function url(): string
    {
        return route('questionnaires.public', $this->token);
    }
}
