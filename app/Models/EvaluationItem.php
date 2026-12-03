<?php

namespace App\Models;

use App\Enums\EvaluationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class EvaluationItem extends Model
{
    protected $fillable = [
        'evaluation_id',
        'evaluation_type_id',
        'status',
        'score',
        'percentile',
        'result',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => EvaluationStatus::class,
            'score' => 'decimal:2',
            'percentile' => 'integer',
            'completed_at' => 'datetime',
        ];
    }

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(Evaluation::class);
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(EvaluationType::class, 'evaluation_type_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(EvaluationAnswer::class);
    }

    public function questionnaireLink(): HasOne
    {
        return $this->hasOne(QuestionnaireLink::class);
    }
}
