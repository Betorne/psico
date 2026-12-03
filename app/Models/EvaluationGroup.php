<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EvaluationGroup extends Model
{
    protected $fillable = [
        'name',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function types(): BelongsToMany
    {
        return $this->belongsToMany(EvaluationType::class, 'evaluation_group_evaluation_type');
    }

    public function jobPositions(): BelongsToMany
    {
        return $this->belongsToMany(JobPosition::class, 'evaluation_group_job_position');
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class);
    }

    public function totalMinutes(): int
    {
        return (int) $this->types->sum('duration_minutes');
    }
}
