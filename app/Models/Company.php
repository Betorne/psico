<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Company extends Model
{
    protected $fillable = [
        'name',
        'tax_id',
        'email',
        'phone',
        'address',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function jobPositions(): HasMany
    {
        return $this->hasMany(JobPosition::class)
            ->orderBy('job_positions.name');
    }

    public function availableJobPositions(): Collection
    {
        return JobPosition::query()
            ->where(fn ($query) => $query->whereNull('company_id')->orWhere('company_id', $this->id))
            ->withCount('workers')
            ->with('evaluationGroups')
            ->orderBy('name')
            ->get();
    }

    public function workers(): HasMany
    {
        return $this->hasMany(Worker::class);
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class);
    }

    public function evaluationItems(): HasManyThrough
    {
        return $this->hasManyThrough(EvaluationItem::class, Evaluation::class);
    }
}
