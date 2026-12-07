<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobPosition extends Model
{
    protected $fillable = [
        'company_id',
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

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function isShared(): bool
    {
        return $this->company_id === null;
    }

    public function workers(): HasMany
    {
        return $this->hasMany(Worker::class);
    }

    public function evaluationGroups(): BelongsToMany
    {
        return $this->belongsToMany(EvaluationGroup::class, 'evaluation_group_job_position');
    }
}
