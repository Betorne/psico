<?php

namespace App\Support;

use App\Enums\AnswerMode;
use App\Models\Question;
use App\Models\QuestionOption;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class AnswerHandler
{
    /**
     * @return array<string, mixed>
     */
    public static function rules(Question $question, string $key): array
    {
        $mode = $question->mode();
        $config = $question->resolvedConfig();
        $options = $question->options;
        $optionCount = $options->count();
        $exists = Rule::exists('question_options', 'id')
            ->where(fn ($query) => $query->where('question_id', $question->id));

        return match ($mode) {
            AnswerMode::Single, AnswerMode::Image => [
                $key => ['required', $exists],
            ],
            AnswerMode::Multiple => [
                $key => [
                    'required',
                    'array',
                    'min:'.max(1, (int) ($config['min'] ?? 1)),
                    'max:'.max(1, (int) ($config['max'] ?? 1)),
                ],
                $key.'.*' => ['distinct', $exists],
            ],
            AnswerMode::Ordering => [
                $key => ['required', 'array', 'size:'.$optionCount],
                $key.'.*' => ['distinct', $exists],
            ],
            AnswerMode::ColorRanking => self::colorRankingRules(
                $key,
                max(1, (int) ($config['rounds'] ?? 2)),
                $optionCount,
                $exists,
            ),
            AnswerMode::Scale => [
                $key => [
                    'required',
                    'integer',
                    'min:'.(int) ($config['min'] ?? 1),
                    'max:'.(int) ($config['max'] ?? 5),
                ],
            ],
            AnswerMode::Text => [
                $key => [
                    'required',
                    'string',
                    'min:'.max(0, (int) ($config['min'] ?? 0)),
                    'max:'.max(1, (int) ($config['max'] ?? 2000)),
                ],
            ],
        };
    }

    /**
     * @return array<string, string>
     */
    public static function messages(Question $question, string $key): array
    {
        $mode = $question->mode();
        $config = $question->resolvedConfig();
        $optionCount = $question->options->count();

        $messages = [
            $key.'.required' => 'Debes responder esta pregunta.',
            $key.'.array' => 'El formato de la respuesta no es válido.',
            $key.'.size' => 'Debes ordenar todas las opciones.',
            $key.'.integer' => 'La escala debe ser un valor numérico entero.',
            $key.'.string' => 'La respuesta debe ser texto.',
            $key.'.min' => 'La respuesta no cumple con el mínimo requerido.',
            $key.'.max' => 'La respuesta supera el máximo permitido.',
        ];

        if ($mode === AnswerMode::Single || $mode === AnswerMode::Image) {
            $messages[$key.'.exists'] = 'La opción seleccionada no pertenece a esta pregunta.';
        }

        if ($mode === AnswerMode::Multiple) {
            $messages[$key.'.min'] = 'Selecciona al menos '.max(1, (int) ($config['min'] ?? 1)).' opción(es).';
            $messages[$key.'.max'] = 'Selecciona como máximo '.max(1, (int) ($config['max'] ?? 1)).' opción(es).';

            for ($index = 0; $index < max(1, (int) ($config['max'] ?? 1)); $index++) {
                $messages[$key.'.'.$index.'.distinct'] = 'No puedes repetir opciones.';
                $messages[$key.'.'.$index.'.exists'] = 'Una opción no pertenece a esta pregunta.';
            }
        }

        if ($mode === AnswerMode::Ordering) {
            for ($index = 0; $index < $optionCount; $index++) {
                $messages[$key.'.'.$index.'.distinct'] = 'No puedes repetir opciones.';
                $messages[$key.'.'.$index.'.exists'] = 'Una opción no pertenece a esta pregunta.';
            }
        }

        if ($mode === AnswerMode::ColorRanking) {
            $rounds = max(1, (int) ($config['rounds'] ?? 2));

            for ($round = 1; $round <= $rounds; $round++) {
                $messages[$key.'.'.$round.'.required'] = 'Debes ordenar las opciones de esta ronda.';
                $messages[$key.'.'.$round.'.array'] = 'El formato de la ronda no es válido.';
                $messages[$key.'.'.$round.'.size'] = 'Debes ordenar todas las opciones de esta ronda.';

                for ($index = 0; $index < $optionCount; $index++) {
                    $messages[$key.'.'.$round.'.'.$index.'.distinct'] = 'No puedes repetir opciones.';
                    $messages[$key.'.'.$round.'.'.$index.'.exists'] = 'Una opción no pertenece a esta pregunta.';
                }
            }
        }

        if ($mode === AnswerMode::Scale) {
            $messages[$key.'.min'] = 'El valor está por debajo del mínimo de la escala.';
            $messages[$key.'.max'] = 'El valor supera el máximo de la escala.';
        }

        if ($mode === AnswerMode::Text) {
            $messages[$key.'.min'] = 'La respuesta es demasiado corta.';
            $messages[$key.'.max'] = 'La respuesta supera el máximo de caracteres.';
        }

        return $messages;
    }

    public static function initialValue(Question $question, ?string $seed = null): mixed
    {
        $config = $question->resolvedConfig();

        return match ($question->mode()) {
            AnswerMode::Single, AnswerMode::Image, AnswerMode::Text => '',
            AnswerMode::Multiple => [],
            AnswerMode::Ordering => self::orderedOptions($question, $seed)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all(),
            AnswerMode::ColorRanking => collect(range(1, max(1, (int) ($config['rounds'] ?? 2))))
                ->mapWithKeys(fn (int $round) => [
                    $round => self::orderedOptions($question, ($seed ?? '').':'.$round)
                        ->pluck('id')
                        ->map(fn ($id) => (int) $id)
                        ->all(),
                ])
                ->all(),
            AnswerMode::Scale => (int) ($config['min'] ?? 1),
        };
    }

    public static function orderedOptions(Question $question, ?string $seed = null): Collection
    {
        $options = $question->options->values();

        if (! ($question->resolvedConfig()['shuffle'] ?? false)) {
            return $options;
        }

        $seed = $seed ?: (string) $question->id;

        return $options
            ->sortBy(fn (QuestionOption $option) => hash('sha256', $seed.'|'.$question->id.'|'.$option->id))
            ->values();
    }

    /**
     * @return array{payload: array<int, mixed>, score: int|null, question_option_id: int|null}
     */
    public static function normalize(Question $question, mixed $value): array
    {
        $mode = $question->mode();
        $config = $question->resolvedConfig();
        $options = $question->options->keyBy('id');

        return match ($mode) {
            AnswerMode::Single, AnswerMode::Image => self::normalizeSingle($options, $value),
            AnswerMode::Multiple => self::normalizeMultiple($question, $options, $value),
            AnswerMode::Ordering => self::normalizeOrdering($question, $options, $value),
            AnswerMode::ColorRanking => self::normalizeColorRanking($question, $options, $config, $value),
            AnswerMode::Scale => self::normalizeScale($question, $value),
            AnswerMode::Text => self::normalizeText($value),
        };
    }

    public static function isCorrect(Question $question, array $payload): ?bool
    {
        $mode = $question->mode();

        if (! in_array($mode, [AnswerMode::Single, AnswerMode::Image, AnswerMode::Multiple], true)) {
            return null;
        }

        $correctIds = $question->options
            ->where('is_correct', true)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->sort()
            ->values();

        if ($correctIds->isEmpty()) {
            return null;
        }

        $selectedIds = collect($payload)
            ->map(fn ($id) => (int) $id)
            ->sort()
            ->values();

        return match ($mode) {
            AnswerMode::Single, AnswerMode::Image => $selectedIds->count() === 1
                && $correctIds->contains($selectedIds->first()),
            AnswerMode::Multiple => $selectedIds->all() === $correctIds->all(),
            default => null,
        };
    }

    public static function scoreScale(Question $question, int $value): int
    {
        $config = $question->resolvedConfig();
        $min = (int) ($config['min'] ?? 1);
        $max = (int) ($config['max'] ?? 5);

        return ($config['reverse'] ?? false)
            ? ($min + $max - $value)
            : $value;
    }

    /**
     * @param  Collection<int, QuestionOption>  $options
     * @return array{payload: array<int, mixed>, score: int|null, question_option_id: int|null}
     */
    private static function normalizeSingle(Collection $options, mixed $value): array
    {
        $option = $options->get((int) $value);

        if (! $option) {
            throw ValidationException::withMessages([
                'answers' => 'La opción seleccionada no pertenece a la pregunta.',
            ]);
        }

        return [
            'payload' => [(int) $option->id],
            'score' => (int) $option->score,
            'question_option_id' => (int) $option->id,
        ];
    }

    /**
     * @param  Collection<int, QuestionOption>  $options
     * @return array{payload: array<int, mixed>, score: int|null, question_option_id: int|null}
     */
    private static function normalizeMultiple(Question $question, Collection $options, mixed $value): array
    {
        $ids = collect(is_array($value) ? $value : [])
            ->map(fn ($id) => (int) $id)
            ->values();

        if ($ids->count() !== $ids->unique()->count()) {
            throw ValidationException::withMessages([
                'answers' => 'No puedes seleccionar la misma opción más de una vez.',
            ]);
        }

        $selected = $question->options->whereIn('id', $ids)->values();

        if ($selected->count() !== $ids->count()) {
            throw ValidationException::withMessages([
                'answers' => 'Una de las opciones seleccionadas no pertenece a la pregunta.',
            ]);
        }

        return [
            'payload' => $selected->pluck('id')->map(fn ($id) => (int) $id)->all(),
            'score' => (int) $selected->sum('score'),
            'question_option_id' => null,
        ];
    }

    /**
     * @param  Collection<int, QuestionOption>  $options
     * @return array{payload: array<int, mixed>, score: int|null, question_option_id: int|null}
     */
    private static function normalizeOrdering(Question $question, Collection $options, mixed $value): array
    {
        $ids = collect(is_array($value) ? $value : [])
            ->map(fn ($id) => (int) $id)
            ->values();

        if ($ids->count() !== $question->options->count()
            || $ids->unique()->count() !== $ids->count()
            || $ids->contains(fn (int $id) => ! $options->has($id))) {
            throw ValidationException::withMessages([
                'answers' => 'El ordenamiento debe incluir todas las opciones exactamente una vez.',
            ]);
        }

        return [
            'payload' => $ids->all(),
            'score' => null,
            'question_option_id' => null,
        ];
    }

    /**
     * @param  Collection<int, QuestionOption>  $options
     * @param  array<string, mixed>  $config
     * @return array{payload: array<int, mixed>, score: int|null, question_option_id: int|null}
     */
    private static function normalizeColorRanking(Question $question, Collection $options, array $config, mixed $value): array
    {
        $rounds = max(1, (int) ($config['rounds'] ?? 2));
        $payload = [];

        for ($round = 1; $round <= $rounds; $round++) {
            $ids = collect(is_array($value) && isset($value[$round]) && is_array($value[$round]) ? $value[$round] : [])
                ->map(fn ($id) => (int) $id)
                ->values();

            if ($ids->count() !== $question->options->count()
                || $ids->unique()->count() !== $ids->count()
                || $ids->contains(fn (int $id) => ! $options->has($id))) {
                throw ValidationException::withMessages([
                    'answers' => 'Cada ronda debe incluir todos los colores exactamente una vez.',
                ]);
            }

            $payload[] = [
                'round' => $round,
                'order' => $ids->all(),
            ];
        }

        return [
            'payload' => $payload,
            'score' => null,
            'question_option_id' => null,
        ];
    }

    /**
     * @return array{payload: array<int, mixed>, score: int|null, question_option_id: int|null}
     */
    private static function normalizeScale(Question $question, mixed $value): array
    {
        $value = (int) $value;

        return [
            'payload' => [$value],
            'score' => self::scoreScale($question, $value),
            'question_option_id' => null,
        ];
    }

    /**
     * @return array{payload: array<int, mixed>, score: int|null, question_option_id: int|null}
     */
    private static function normalizeText(mixed $value): array
    {
        return [
            'payload' => [trim((string) $value)],
            'score' => null,
            'question_option_id' => null,
        ];
    }

    /**
     * @param  array<string, mixed>  $exists
     * @return array<string, mixed>
     */
    private static function colorRankingRules(string $key, int $rounds, int $optionCount, mixed $exists): array
    {
        $rules = [
            $key => ['required', 'array', 'size:'.$rounds],
        ];

        for ($round = 1; $round <= $rounds; $round++) {
            $rules[$key.'.'.$round] = ['required', 'array', 'size:'.$optionCount];
            $rules[$key.'.'.$round.'.*'] = ['distinct', $exists];
        }

        return $rules;
    }
}
