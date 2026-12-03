<?php

namespace App\Models;

use App\Enums\EvaluationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Evaluation extends Model
{
    protected $fillable = [
        'company_id',
        'worker_id',
        'job_position_id',
        'evaluation_group_id',
        'code',
        'status',
        'scheduled_for',
        'completed_at',
        'notes',
        'questionnaire_score',
        'questionnaire_max_score',
        'psychologist_notes',
        'psychologist_evaluated_at',
        'certificate_code',
        'certificate_issued_at',
        'certificate_signer',
    ];

    protected function casts(): array
    {
        return [
            'status' => EvaluationStatus::class,
            'scheduled_for' => 'date',
            'completed_at' => 'datetime',
            'questionnaire_score' => 'decimal:2',
            'questionnaire_max_score' => 'decimal:2',
            'psychologist_evaluated_at' => 'datetime',
            'certificate_issued_at' => 'datetime',
            'certificate_signer' => 'array',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function worker(): BelongsTo
    {
        return $this->belongsTo(Worker::class);
    }

    public function jobPosition(): BelongsTo
    {
        return $this->belongsTo(JobPosition::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(EvaluationGroup::class, 'evaluation_group_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(EvaluationItem::class);
    }

    public function completedItems(): int
    {
        return $this->items->where('status', EvaluationStatus::Completed)->count();
    }

    public function isCertificateReady(): bool
    {
        return $this->status === EvaluationStatus::Completed
            && $this->psychologist_evaluated_at !== null
            && $this->items->every(fn (EvaluationItem $item) => $item->status === EvaluationStatus::Completed);
    }

    public function issueCertificate(): ?string
    {
        if (! $this->isCertificateReady()) {
            return null;
        }

        if (! $this->certificate_code) {
            $signer = PsychologistProfile::current()?->certificateData();

            if (filled($signer['signature_path'] ?? null)
                && Storage::disk('public')->exists($signer['signature_path'])) {
                $extension = pathinfo($signer['signature_path'], PATHINFO_EXTENSION) ?: 'png';
                $snapshot = 'certificate-signatures/'.$this->code.'.'.$extension;

                Storage::disk('public')->copy($signer['signature_path'], $snapshot);

                $signer['signature_path'] = $snapshot;
            }

            $this->update([
                'certificate_code' => 'CERT-'.$this->code,
                'certificate_issued_at' => now(),
                'certificate_signer' => $signer,
            ]);
        }

        return $this->certificate_code;
    }

    public function refreshQuestionnaireTotals(): void
    {
        $items = $this->items()
            ->with(['type.questionnaire.questions.options'])
            ->whereHas('type.questionnaire')
            ->get();

        if ($items->isEmpty()) {
            $this->forceFill([
                'questionnaire_score' => null,
                'questionnaire_max_score' => null,
            ])->save();

            return;
        }

        $score = $items
            ->whereNotNull('score')
            ->sum(fn (EvaluationItem $item) => (float) $item->score);

        $max = $items->sum(
            fn (EvaluationItem $item) => $item->type->questionnaire->maxScore(),
        );

        $this->forceFill([
            'questionnaire_score' => $score,
            'questionnaire_max_score' => $max,
        ])->save();
    }

    public function progress(): int
    {
        $total = $this->items->count();

        return $total === 0 ? 0 : (int) round($this->completedItems() / $total * 100);
    }

    public static function nextCode(): string
    {
        $year = now()->format('Y');
        $prefix = "EVL-{$year}-";

        $lastCode = static::query()
            ->where('code', 'like', $prefix.'%')
            ->orderByDesc('code')
            ->value('code');

        $sequence = $lastCode ? ((int) substr($lastCode, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }
}
