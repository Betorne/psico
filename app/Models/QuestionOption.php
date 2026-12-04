<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class QuestionOption extends Model
{
    protected $fillable = [
        'question_id',
        'label',
        'score',
        'is_correct',
        'image_path',
        'color',
        'position',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'integer',
            'is_correct' => 'boolean',
        ];
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(EvaluationAnswer::class);
    }

    public function imageUrl(): ?string
    {
        return filled($this->image_path) && Storage::disk('public')->exists($this->image_path)
            ? asset('storage/'.$this->image_path)
            : null;
    }
}
