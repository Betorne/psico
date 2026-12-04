<?php

namespace App\Models;

use App\Enums\AnswerMode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Question extends Model
{
    protected $fillable = [
        'questionnaire_id',
        'text',
        'position',
        'answer_mode',
        'config',
        'image_path',
    ];

    protected function casts(): array
    {
        return [
            'answer_mode' => AnswerMode::class,
            'config' => 'array',
        ];
    }

    public function questionnaire(): BelongsTo
    {
        return $this->belongsTo(Questionnaire::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class)->orderBy('position')->orderBy('id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(EvaluationAnswer::class);
    }

    public function mode(): AnswerMode
    {
        return $this->answer_mode instanceof AnswerMode
            ? $this->answer_mode
            : AnswerMode::Single;
    }

    /**
     * @return array<string, mixed>
     */
    public function resolvedConfig(): array
    {
        return array_merge($this->mode()->defaultConfig(), $this->config ?? []);
    }

    public function imageUrl(): ?string
    {
        return filled($this->image_path) && Storage::disk('public')->exists($this->image_path)
            ? asset('storage/'.$this->image_path)
            : null;
    }

    public function maxScore(): int
    {
        $config = $this->resolvedConfig();

        return match ($this->mode()) {
            AnswerMode::Single, AnswerMode::Image => (int) $this->options->max('score'),
            AnswerMode::Multiple => (int) $this->options
                ->sortByDesc('score')
                ->take(max(1, (int) ($config['max'] ?? 1)))
                ->sum('score'),
            AnswerMode::Scale => (int) ($config['max'] ?? 5),
            default => 0,
        };
    }
}
