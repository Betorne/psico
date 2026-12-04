<?php

namespace App\Support;

use App\Enums\EvaluationStatus;
use App\Models\EvaluationAnswer;
use App\Models\EvaluationItem;
use App\Models\Question;
use App\Models\Questionnaire;
use App\Models\QuestionnaireLink;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class QuestionnaireResponder
{
    /**
     * @return array<int, mixed>
     */
    public static function initialize(Questionnaire $questionnaire, string $seed): array
    {
        return $questionnaire->questions
            ->mapWithKeys(fn (Question $question) => [
                $question->id => AnswerHandler::initialValue($question, $seed),
            ])
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public static function rules(Questionnaire $questionnaire, string $prefix = 'answers'): array
    {
        $rules = [];

        foreach ($questionnaire->questions as $question) {
            $rules = array_merge($rules, AnswerHandler::rules($question, $prefix.'.'.$question->id));
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public static function messages(Questionnaire $questionnaire, string $prefix = 'answers'): array
    {
        $messages = [];

        foreach ($questionnaire->questions as $question) {
            $messages = array_merge($messages, AnswerHandler::messages($question, $prefix.'.'.$question->id));
        }

        return $messages;
    }

    public static function persist(
        EvaluationItem $item,
        Questionnaire $questionnaire,
        array $answers,
        ?QuestionnaireLink $link = null,
    ): void {
        if ($item->answers()->exists()) {
            throw ValidationException::withMessages([
                'answers' => 'Las respuestas de este cuestionario ya fueron registradas y no pueden modificarse.',
            ]);
        }

        DB::transaction(function () use ($item, $questionnaire, $answers, $link) {
            $total = 0;
            $max = $questionnaire->maxScore();

            foreach ($questionnaire->questions as $question) {
                $normalized = AnswerHandler::normalize($question, $answers[$question->id] ?? null);

                EvaluationAnswer::query()->create([
                    'evaluation_item_id' => $item->id,
                    'question_id' => $question->id,
                    'question_option_id' => $normalized['question_option_id'],
                    'answer' => $normalized['payload'],
                    'score' => $normalized['score'] ?? 0,
                ]);

                if ($normalized['score'] !== null) {
                    $total += $normalized['score'];
                }
            }

            $item->update([
                'status' => EvaluationStatus::Completed,
                'score' => $max > 0 ? $total : null,
                'result' => $max > 0
                    ? "Puntaje total del cuestionario: {$total} / {$max}."
                    : 'Respuestas registradas correctamente.',
                'completed_at' => now(),
            ]);

            $link?->update(['submitted_at' => now()]);

            $evaluation = $item->evaluation()->firstOrFail();
            $evaluation->refresh();

            $allCompleted = $evaluation->items()
                ->get()
                ->every(fn (EvaluationItem $evaluationItem) => $evaluationItem->status === EvaluationStatus::Completed);

            if ($allCompleted && $evaluation->status !== EvaluationStatus::Completed) {
                $evaluation->update([
                    'status' => EvaluationStatus::Completed,
                    'completed_at' => now(),
                ]);
            }

            $evaluation->refreshQuestionnaireTotals();
        });
    }
}
