<?php

use App\Enums\AnswerMode;
use App\Models\EvaluationType;
use App\Models\Question;
use App\Models\Questionnaire;
use Flux\Flux;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Title('Cuestionario de evaluación')] class extends Component {
    use WithFileUploads;

    public int $typeId;

    public array $form = [
        'title' => '',
        'instructions' => '',
        'is_active' => true,
    ];

    public array $questions = [];

    public function mount(EvaluationType $evaluationType): void
    {
        $this->typeId = $evaluationType->id;

        $questionnaire = $evaluationType->questionnaire()
            ->with(['questions.options'])
            ->first();

        if ($questionnaire) {
            $this->form = [
                'title' => $questionnaire->title,
                'instructions' => $questionnaire->instructions ?? '',
                'is_active' => $questionnaire->is_active,
            ];

            $this->questions = $questionnaire->questions
                ->values()
                ->map(fn (Question $question) => [
                    'id' => $question->id,
                    'text' => $question->text,
                    'image_path' => $question->image_path,
                    'image' => null,
                    'remove_image' => false,
                    'answer_mode' => $question->mode()->value,
                    'config' => array_merge($question->mode()->defaultConfig(), $question->config ?? []),
                    'options' => $question->options
                        ->values()
                        ->map(fn ($option, $optionIndex) => [
                            'id' => $option->id,
                            'label' => $option->label,
                            'score' => $option->score,
                            'is_correct' => $option->is_correct,
                            'color' => $option->color ?: $this->colorPalette()[$optionIndex % count($this->colorPalette())],
                            'image_path' => $option->image_path,
                            'image' => null,
                            'remove_image' => false,
                        ])
                        ->all(),
                ])
                ->all();
        } else {
            $this->form['title'] = 'Cuestionario · '.$evaluationType->name;
            $this->questions = [$this->blankQuestion()];
        }
    }

    private function blankQuestion(): array
    {
        return [
            'id' => null,
            'text' => '',
            'image_path' => null,
            'image' => null,
            'remove_image' => false,
            'answer_mode' => AnswerMode::Single->value,
            'config' => AnswerMode::Single->defaultConfig(),
            'options' => [$this->blankOption(), $this->blankOption()],
        ];
    }

    private function blankOption(): array
    {
        return [
            'id' => null,
            'label' => '',
            'score' => 0,
            'is_correct' => false,
            'color' => $this->colorPalette()[0],
            'image_path' => null,
            'image' => null,
            'remove_image' => false,
        ];
    }

    /**
     * @return array<int, string>
     */
    private function colorPalette(): array
    {
        return ['#ef4444', '#3b82f6', '#22c55e', '#eab308', '#a855f7', '#f97316', '#ec4899', '#6b7280'];
    }

    #[Computed]
    public function evaluationType(): EvaluationType
    {
        return EvaluationType::query()->findOrFail($this->typeId);
    }

    #[Computed]
    public function questionnaire(): ?Questionnaire
    {
        return $this->evaluationType->questionnaire;
    }

    public function answerModeOptions(): array
    {
        return AnswerMode::options();
    }

    public function addQuestion(): void
    {
        $this->questions[] = $this->blankQuestion();
    }

    public function removeQuestion(int $index): void
    {
        unset($this->questions[$index]);
        $this->questions = array_values($this->questions);

        if ($this->questions === []) {
            $this->questions[] = $this->blankQuestion();
        }
    }

    public function updateQuestionMode(int $index): void
    {
        $mode = AnswerMode::tryFrom($this->questions[$index]['answer_mode'] ?? '')
            ?? AnswerMode::Single;

        $this->questions[$index]['config'] = $mode->defaultConfig();

        if ($mode->usesOptions() && empty($this->questions[$index]['options'])) {
            $this->questions[$index]['options'] = [$this->blankOption(), $this->blankOption()];
        }

        if ($mode === AnswerMode::ColorRanking) {
            foreach ($this->questions[$index]['options'] as $optionIndex => $option) {
                if (empty($option['color'])) {
                    $this->questions[$index]['options'][$optionIndex]['color'] = $this->colorPalette()[$optionIndex % count($this->colorPalette())];
                }
            }
        }
    }

    public function addOption(int $questionIndex): void
    {
        $option = $this->blankOption();
        $option['color'] = $this->colorPalette()[count($this->questions[$questionIndex]['options']) % count($this->colorPalette())];

        $this->questions[$questionIndex]['options'][] = $option;
    }

    public function removeOption(int $questionIndex, int $optionIndex): void
    {
        unset($this->questions[$questionIndex]['options'][$optionIndex]);
        $this->questions[$questionIndex]['options'] = array_values($this->questions[$questionIndex]['options']);

        if ($this->questions[$questionIndex]['options'] === []) {
            $this->questions[$questionIndex]['options'][] = $this->blankOption();
        }
    }

    public function removeQuestionUpload(int $questionIndex): void
    {
        $this->questions[$questionIndex]['image'] = null;
    }

    public function removeQuestionImage(int $questionIndex): void
    {
        $this->questions[$questionIndex]['image'] = null;
        $this->questions[$questionIndex]['remove_image'] = true;
    }

    public function removeOptionUpload(int $questionIndex, int $optionIndex): void
    {
        $this->questions[$questionIndex]['options'][$optionIndex]['image'] = null;
    }

    public function removeOptionImage(int $questionIndex, int $optionIndex): void
    {
        $this->questions[$questionIndex]['options'][$optionIndex]['image'] = null;
        $this->questions[$questionIndex]['options'][$optionIndex]['remove_image'] = true;
    }

    public function save(): void
    {
        $rules = [
            'form.title' => ['required', 'string', 'max:255'],
            'form.instructions' => ['nullable', 'string', 'max:3000'],
            'form.is_active' => ['boolean'],
            'questions' => ['required', 'array', 'min:1'],
            'questions.*.text' => ['required', 'string', 'max:1000'],
            'questions.*.image' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'questions.*.answer_mode' => ['nullable', Rule::enum(AnswerMode::class)],
            'questions.*.config' => ['nullable', 'array'],
        ];

        foreach ($this->questions as $index => $questionData) {
            $mode = AnswerMode::tryFrom($questionData['answer_mode'] ?? '') ?? AnswerMode::Single;

            if ($mode->usesOptions()) {
                $rules["questions.{$index}.options"] = ['required', 'array', 'min:2'];
                $rules["questions.{$index}.options.*.label"] = ['required', 'string', 'max:255'];
                $rules["questions.{$index}.options.*.image"] = ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'];
                $rules["questions.{$index}.options.*.is_correct"] = ['nullable', 'boolean'];

                if (in_array($mode, [AnswerMode::Single, AnswerMode::Multiple, AnswerMode::Image], true)) {
                    $rules["questions.{$index}.options.*.score"] = ['required', 'integer', 'min:0', 'max:9999'];
                }

                if ($mode === AnswerMode::ColorRanking) {
                    $rules["questions.{$index}.options.*.color"] = ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'];
                }

                if ($mode === AnswerMode::Image) {
                    $rules["questions.{$index}.options"][] = function ($attribute, $value, $fail) use ($questionData) {
                        foreach ($questionData['options'] ?? [] as $option) {
                            $hasImage = ! empty($option['image'])
                                || (! empty($option['image_path']) && ! ($option['remove_image'] ?? false));

                            if (! $hasImage) {
                                $fail('Cada opción del modo de imagen debe tener una imagen.');

                                return;
                            }
                        }
                    };
                }
            }

            switch ($mode) {
                case AnswerMode::Single:
                case AnswerMode::Image:
                case AnswerMode::Ordering:
                    $rules["questions.{$index}.config.shuffle"] = ['nullable', 'boolean'];
                    break;

                case AnswerMode::Multiple:
                    $rules["questions.{$index}.config.min"] = ['required', 'integer', 'min:1'];
                    $rules["questions.{$index}.config.max"] = [
                        'required',
                        'integer',
                        'min:1',
                        'gte:questions.'.$index.'.config.min',
                        function ($attribute, $value, $fail) use ($questionData) {
                            if ((int) $value > count($questionData['options'] ?? [])) {
                                $fail('El máximo de selecciones no puede superar el número de opciones.');
                            }
                        },
                    ];
                    $rules["questions.{$index}.config.shuffle"] = ['nullable', 'boolean'];
                    break;

                case AnswerMode::ColorRanking:
                    $rules["questions.{$index}.config.rounds"] = ['required', 'integer', 'min:1', 'max:10'];
                    $rules["questions.{$index}.config.shuffle"] = ['nullable', 'boolean'];
                    break;

                case AnswerMode::Scale:
                    $rules["questions.{$index}.config.min"] = ['required', 'integer'];
                    $rules["questions.{$index}.config.max"] = ['required', 'integer', 'gt:questions.'.$index.'.config.min'];
                    $rules["questions.{$index}.config.reverse"] = ['nullable', 'boolean'];
                    break;

                case AnswerMode::Text:
                    $rules["questions.{$index}.config.min"] = ['required', 'integer', 'min:0'];
                    $rules["questions.{$index}.config.max"] = ['required', 'integer', 'min:1', 'gte:questions.'.$index.'.config.min'];
                    break;
            }
        }

        $validated = $this->validate($rules);

        $type = $this->evaluationType;

        $questionnaire = $type->questionnaire()->firstOrCreate([], [
            'title' => $validated['form']['title'],
        ]);

        $questionnaire->update([
            'title' => $validated['form']['title'],
            'instructions' => $validated['form']['instructions'] ?: null,
            'is_active' => $validated['form']['is_active'],
        ]);

        $keptQuestions = [];

        foreach ($this->questions as $position => $questionData) {
            $mode = AnswerMode::tryFrom($questionData['answer_mode'] ?? '') ?? AnswerMode::Single;
            $question = null;

            if (! empty($questionData['id'])) {
                $question = $questionnaire->questions()->whereKey($questionData['id'])->first();
            }

            $question ??= new Question(['questionnaire_id' => $questionnaire->id]);

            $questionImagePath = $this->resolveImagePath($questionData, 'question-images');

            $question->fill([
                'text' => $questionData['text'],
                'position' => $position,
                'answer_mode' => $mode->value,
                'config' => $this->normalizeConfig(
                    $mode,
                    $questionData['config'] ?? [],
                    count($questionData['options'] ?? []),
                ),
                'image_path' => $questionImagePath,
            ])->save();

            $this->questions[$position]['image'] = null;
            $this->questions[$position]['image_path'] = $questionImagePath;
            $this->questions[$position]['remove_image'] = false;

            $keptQuestions[] = $question->id;

            if (! $mode->usesOptions()) {
                $question->options()->get()->each(function ($option) {
                    $this->deleteImageFile($option->image_path);
                    $option->delete();
                });

                continue;
            }

            $keptOptions = [];

            foreach ($questionData['options'] as $optionPosition => $optionData) {
                $option = null;

                if (! empty($optionData['id'])) {
                    $option = $question->options()->whereKey($optionData['id'])->first();
                }

                $option ??= $question->options()->make();

                $optionImagePath = $this->resolveImagePath($optionData, 'question-option-images');
                $scored = in_array($mode, [AnswerMode::Single, AnswerMode::Multiple, AnswerMode::Image], true);

                $option->fill([
                    'label' => $optionData['label'],
                    'score' => $scored ? (int) ($optionData['score'] ?? 0) : 0,
                    'is_correct' => $scored ? (bool) ($optionData['is_correct'] ?? false) : false,
                    'color' => $mode === AnswerMode::ColorRanking
                        ? (filled($optionData['color'] ?? null) ? $optionData['color'] : $this->colorPalette()[0])
                        : null,
                    'image_path' => $optionImagePath,
                    'position' => $optionPosition,
                ])->save();

                $this->questions[$position]['options'][$optionPosition]['image'] = null;
                $this->questions[$position]['options'][$optionPosition]['image_path'] = $optionImagePath;
                $this->questions[$position]['options'][$optionPosition]['remove_image'] = false;

                $keptOptions[] = $option->id;
            }

            $question->options()->whereNotIn('id', $keptOptions)->get()->each(function ($option) {
                $this->deleteImageFile($option->image_path);
                $option->delete();
            });
        }

        $questionnaire->questions()->with('options')->whereNotIn('id', $keptQuestions)->get()->each(function (Question $question) {
            $this->deleteImageFile($question->image_path);

            foreach ($question->options as $option) {
                $this->deleteImageFile($option->image_path);
            }

            $question->delete();
        });

        $type->items()->with('evaluation')->get()->each(
            fn ($item) => $item->evaluation?->refreshQuestionnaireTotals(),
        );

        unset($this->questionnaire);

        Flux::toast(variant: 'success', text: 'Cuestionario guardado correctamente.');
    }

    public function deleteQuestionnaire(): void
    {
        $questionnaire = $this->questionnaire;

        if ($questionnaire) {
            $questionnaire->load('questions.options');

            foreach ($questionnaire->questions as $question) {
                $this->deleteImageFile($question->image_path);

                foreach ($question->options as $option) {
                    $this->deleteImageFile($option->image_path);
                }
            }

            $questionnaire->delete();
        }

        $this->evaluationType->items()->with('evaluation')->get()->each(
            fn ($item) => $item->evaluation?->refreshQuestionnaireTotals(),
        );

        $this->form = [
            'title' => 'Cuestionario · '.$this->evaluationType->name,
            'instructions' => '',
            'is_active' => true,
        ];
        $this->questions = [$this->blankQuestion()];

        unset($this->questionnaire);

        Flux::toast(variant: 'success', text: 'Cuestionario eliminado.');
    }

    private function resolveImagePath(array $data, string $directory): ?string
    {
        $current = $data['image_path'] ?? null;

        if (! empty($data['image']) && is_object($data['image'])) {
            $this->deleteImageFile($current);

            return $this->storeUploadedImage($data['image'], $directory);
        }

        if ($data['remove_image'] ?? false) {
            $this->deleteImageFile($current);

            return null;
        }

        return $current;
    }

    private function deleteImageFile(?string $path): void
    {
        if (filled($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    private function storeUploadedImage(object $file, string $directory): ?string
    {
        $disk = Storage::disk('public');

        $name = null;

        if (method_exists($file, 'hashName')) {
            $name = $file->hashName();
        }

        if (! $name && method_exists($file, 'getClientOriginalName')) {
            $name = $file->getClientOriginalName();
        }

        $name = preg_replace('/[^a-zA-Z0-9._-]+/', '-', basename((string) $name)) ?: \Illuminate\Support\Str::random(40);
        $target = trim($directory.'/'.$name, '/');

        $contents = null;

        if (method_exists($file, 'get')) {
            $contents = $file->get();
        }

        if (($contents === null || $contents === '') && method_exists($file, 'getContents')) {
            $contents = @$file->getContents();
        }

        if ($contents === null || $contents === '') {
            $realPath = null;

            if (method_exists($file, 'getRealPath')) {
                $realPath = $file->getRealPath();
            }

            if ((! $realPath || ! is_file($realPath)) && method_exists($file, 'getPathname')) {
                $realPath = $file->getPathname();
            }

            if ($realPath && is_file($realPath)) {
                $contents = @file_get_contents($realPath);
            }
        }

        if ($contents !== null && $contents !== '') {
            $disk->put($target, $contents);

            return $target;
        }

        if (method_exists($file, 'store')) {
            $path = $file->store($directory, 'public');

            return $path ?: null;
        }

        return null;
    }

    public function totalMaxScore(): int
    {
        return (int) collect($this->questions)->sum(function (array $question) {
            $mode = AnswerMode::tryFrom($question['answer_mode'] ?? '') ?? AnswerMode::Single;
            $config = array_merge($mode->defaultConfig(), $question['config'] ?? []);
            $scores = collect($question['options'] ?? [])
                ->pluck('score')
                ->map(fn ($score) => (int) $score);

            return match ($mode) {
                AnswerMode::Single, AnswerMode::Image => (int) $scores->max(),
                AnswerMode::Multiple => (int) $scores
                    ->sortDesc()
                    ->take(max(1, (int) ($config['max'] ?? 1)))
                    ->sum(),
                AnswerMode::Scale => (int) ($config['max'] ?? 5),
                default => 0,
            };
        });
    }

    private function normalizeConfig(AnswerMode $mode, array $config, int $optionCount = 0): array
    {
        $config = array_merge($mode->defaultConfig(), $config);

        return match ($mode) {
            AnswerMode::Single, AnswerMode::Image, AnswerMode::Ordering => [
                'shuffle' => (bool) ($config['shuffle'] ?? false),
            ],
            AnswerMode::Multiple => (function () use ($config, $optionCount) {
                $min = max(1, (int) ($config['min'] ?? 1));
                $max = max($min, (int) ($config['max'] ?? 2));

                if ($optionCount > 0) {
                    $max = min($max, $optionCount);
                    $min = min($min, $max);
                }

                return [
                    'min' => $min,
                    'max' => $max,
                    'shuffle' => (bool) ($config['shuffle'] ?? false),
                ];
            })(),
            AnswerMode::ColorRanking => [
                'rounds' => max(1, min(10, (int) ($config['rounds'] ?? 2))),
                'shuffle' => (bool) ($config['shuffle'] ?? false),
            ],
            AnswerMode::Scale => (function () use ($config) {
                $min = (int) ($config['min'] ?? 1);
                $max = (int) ($config['max'] ?? 5);

                if ($max <= $min) {
                    $max = $min + 1;
                }

                return [
                    'min' => $min,
                    'max' => $max,
                    'scale' => $max - $min + 1,
                    'reverse' => (bool) ($config['reverse'] ?? false),
                ];
            })(),
            AnswerMode::Text => (function () use ($config) {
                $min = max(0, (int) ($config['min'] ?? 0));
                $max = max($min + 1, (int) ($config['max'] ?? 2000));

                return [
                    'min' => $min,
                    'max' => $max,
                ];
            })(),
        };
    }
}; ?>

<div class="flex flex-col gap-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="flex flex-col gap-2">
            <flux:button variant="ghost" size="sm" icon="arrow-left" :href="route('evaluation-types.index')" wire:navigate class="-ms-2 w-fit">
                Tipos de evaluación
            </flux:button>
            <div class="flex flex-wrap items-center gap-3">
                <flux:heading size="xl">{{ $this->evaluationType->name }}</flux:heading>
                <flux:badge color="zinc">{{ $this->evaluationType->code }}</flux:badge>
                <flux:badge :color="$this->questionnaire ? 'green' : 'amber'">
                    {{ $this->questionnaire ? 'Cuestionario creado' : 'Sin cuestionario' }}
                </flux:badge>
            </div>
            <flux:text>
                Define las preguntas, el modo de respuesta y la configuración de cada una.
            </flux:text>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($this->questionnaire)
                <flux:button variant="danger" icon="trash" wire:click="deleteQuestionnaire" wire:confirm="¿Eliminar el cuestionario y todas sus preguntas?">
                    Eliminar cuestionario
                </flux:button>
            @endif
            <flux:button variant="primary" icon="check" wire:click="save">
                Guardar cuestionario
            </flux:button>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
            <flux:text class="text-xs uppercase tracking-wide">Preguntas</flux:text>
            <div class="mt-1 text-2xl font-semibold">{{ count($questions) }}</div>
        </div>
        <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
            <flux:text class="text-xs uppercase tracking-wide">Puntaje máximo</flux:text>
            <div class="mt-1 text-2xl font-semibold">{{ $this->totalMaxScore() }}</div>
        </div>
        <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
            <flux:text class="text-xs uppercase tracking-wide">Categoría</flux:text>
            <div class="mt-1 text-lg font-semibold">{{ $this->evaluationType->category }}</div>
        </div>
    </div>

    <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
        <div class="grid gap-4 sm:grid-cols-2">
            <flux:input wire:model="form.title" label="Título del cuestionario" placeholder="Ej. Inventario de Depresión de Beck" required />
            <div class="flex items-end">
                <flux:switch wire:model="form.is_active" label="Cuestionario disponible para llenarse en las evaluaciones" />
            </div>
        </div>
        <div class="mt-4">
            <flux:textarea wire:model="form.instructions" label="Instrucciones" rows="2" placeholder="Indicaciones generales para responder el cuestionario..." />
        </div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <flux:heading size="lg">Preguntas</flux:heading>
            <flux:subheading>Cada pregunta puede usar un modo de respuesta distinto.</flux:subheading>
        </div>
        <flux:button icon="plus" wire:click="addQuestion">Agregar pregunta</flux:button>
    </div>

    <div class="flex flex-col gap-4">
        @foreach ($questions as $questionIndex => $question)
            @php
                $mode = \App\Enums\AnswerMode::tryFrom($question['answer_mode'] ?? '') ?? \App\Enums\AnswerMode::Single;
                $config = array_merge($mode->defaultConfig(), $question['config'] ?? []);
            @endphp

            <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700" wire:key="question-{{ $question['id'] ?? 'new-'.$questionIndex }}">
                <div class="flex items-start gap-3">
                    <flux:badge color="blue" class="mt-1 shrink-0">{{ $questionIndex + 1 }}</flux:badge>
                    <div class="flex-1">
                        <flux:textarea wire:model="questions.{{ $questionIndex }}.text" rows="2" placeholder="Escribe el enunciado de la pregunta..." required />
                        @error('questions.'.$questionIndex.'.text')
                            <flux:text class="mt-1 text-sm text-red-600">{{ $message }}</flux:text>
                        @enderror
                    </div>
                    <flux:button
                        size="sm"
                        variant="ghost"
                        icon="trash"
                        wire:click="removeQuestion({{ $questionIndex }})"
                        wire:confirm="¿Eliminar esta pregunta?"
                    />
                </div>

                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    <flux:select
                        wire:model.live="questions.{{ $questionIndex }}.answer_mode"
                        wire:change="updateQuestionMode({{ $questionIndex }})"
                        label="Modo de respuesta"
                    >
                        @foreach ($this->answerModeOptions() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </flux:select>

                    <div class="flex items-end">
                        <flux:text class="text-xs text-zinc-500">{{ $mode->description() }}</flux:text>
                    </div>
                </div>

                <div class="mt-3 grid gap-3 sm:grid-cols-[1fr_auto] sm:items-start">
                    <div>
                        <label class="text-sm font-medium">Imagen del enunciado (opcional)</label>
                        <input
                            type="file"
                            wire:model="questions.{{ $questionIndex }}.image"
                            accept="image/png,image/jpeg,image/webp"
                            class="mt-1 block w-full text-sm text-zinc-600 file:me-3 file:rounded-md file:border-0 file:bg-zinc-100 file:px-3 file:py-2 file:text-sm file:font-medium file:text-zinc-700 hover:file:bg-zinc-200 dark:text-zinc-300 dark:file:bg-zinc-800 dark:file:text-zinc-200"
                        >
                        <flux:text class="mt-1 text-xs text-zinc-500">PNG, JPG o WEBP hasta 4 MB.</flux:text>
                        @error('questions.'.$questionIndex.'.image')
                            <flux:text class="mt-1 text-sm text-red-600">{{ $message }}</flux:text>
                        @enderror
                    </div>

                    @if (! ($question['remove_image'] ?? false) || ($question['image'] ?? null))
                        @if ($question['image'] ?? null)
                            <div class="relative w-fit">
                                <img src="{{ $question['image']->temporaryUrl() }}" alt="Imagen del enunciado" class="h-24 w-24 rounded-lg border border-zinc-200 object-cover dark:border-zinc-700">
                                <flux:button
                                    size="xs"
                                    variant="ghost"
                                    icon="x-mark"
                                    class="absolute -end-2 -top-2"
                                    wire:click="removeQuestionUpload({{ $questionIndex }})"
                                />
                            </div>
                        @elseif ($question['image_path'] ?? null)
                            <div class="relative w-fit">
                                <img src="{{ asset('storage/'.$question['image_path']) }}" alt="Imagen del enunciado" class="h-24 w-24 rounded-lg border border-zinc-200 object-cover dark:border-zinc-700">
                                <flux:button
                                    size="xs"
                                    variant="ghost"
                                    icon="x-mark"
                                    class="absolute -end-2 -top-2"
                                    wire:click="removeQuestionImage({{ $questionIndex }})"
                                />
                            </div>
                        @endif
                    @endif
                </div>

                @if ($mode->usesOptions())
                    <div class="mt-3 flex flex-wrap items-center gap-4">
                        <flux:switch wire:model="questions.{{ $questionIndex }}.config.shuffle" label="Mezclar opciones en el servidor" />
                    </div>
                @endif

                @if ($mode === \App\Enums\AnswerMode::Multiple)
                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        <flux:input wire:model="questions.{{ $questionIndex }}.config.min" type="number" min="1" label="Mínimo de selecciones" />
                        <flux:input wire:model="questions.{{ $questionIndex }}.config.max" type="number" min="1" label="Máximo de selecciones" />
                    </div>
                @endif

                @if ($mode === \App\Enums\AnswerMode::ColorRanking)
                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        <flux:input wire:model="questions.{{ $questionIndex }}.config.rounds" type="number" min="1" max="10" label="Número de rondas" />
                    </div>
                    <flux:text class="mt-1 text-xs text-zinc-500">
                        Las rondas se muestran por separado: al confirmar una ronda desaparece y aparece la siguiente con los mismos colores pero desordenados.
                    </flux:text>
                @endif

                @if ($mode === \App\Enums\AnswerMode::Scale)
                    <div class="mt-3 grid gap-3 sm:grid-cols-3">
                        <flux:input wire:model="questions.{{ $questionIndex }}.config.min" type="number" label="Valor mínimo" />
                        <flux:input wire:model="questions.{{ $questionIndex }}.config.max" type="number" label="Valor máximo" />
                        <div class="flex items-end">
                            <flux:switch wire:model="questions.{{ $questionIndex }}.config.reverse" label="Puntuación inversa" />
                        </div>
                    </div>
                    <flux:text class="mt-1 text-xs text-zinc-500">
                        La escala tendrá {{ max(1, (int) ($config['max'] ?? 5) - (int) ($config['min'] ?? 1) + 1) }} puntos.
                    </flux:text>
                @endif

                @if ($mode === \App\Enums\AnswerMode::Text)
                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        <flux:input wire:model="questions.{{ $questionIndex }}.config.min" type="number" min="0" label="Mínimo de caracteres" />
                        <flux:input wire:model="questions.{{ $questionIndex }}.config.max" type="number" min="1" label="Máximo de caracteres" />
                    </div>
                @endif

                @if ($mode->usesOptions())
                    <div class="mt-4 space-y-2 ps-8">
                        <div class="flex items-center justify-between">
                            <flux:text class="text-xs font-medium uppercase tracking-wide">Opciones de respuesta</flux:text>
                            <flux:button size="xs" variant="ghost" icon="plus" wire:click="addOption({{ $questionIndex }})">
                                Agregar opción
                            </flux:button>
                        </div>

                        @foreach ($question['options'] as $optionIndex => $option)
                            @php
                                $scored = in_array($mode, [\App\Enums\AnswerMode::Single, \App\Enums\AnswerMode::Multiple, \App\Enums\AnswerMode::Image], true);
                                $optionImageUrl = ($option['image'] ?? null)
                                    ? $option['image']->temporaryUrl()
                                    : (! empty($option['image_path']) ? asset('storage/'.$option['image_path']) : null);
                            @endphp

                            <div class="rounded-lg border border-zinc-200 p-3 dark:border-zinc-700" wire:key="option-{{ $option['id'] ?? 'new-'.$questionIndex.'-'.$optionIndex }}">
                                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                                    <div class="flex-1">
                                        <flux:input
                                            wire:model="questions.{{ $questionIndex }}.options.{{ $optionIndex }}.label"
                                            placeholder="{{ $mode === \App\Enums\AnswerMode::Image ? 'Etiqueta / texto alternativo' : 'Ej. No me siento triste' }}"
                                            size="sm"
                                            required
                                        />
                                        @error('questions.'.$questionIndex.'.options.'.$optionIndex.'.label')
                                            <flux:text class="mt-1 text-sm text-red-600">{{ $message }}</flux:text>
                                        @enderror
                                    </div>

                                    @if ($scored)
                                        <div class="w-full sm:w-28">
                                            <flux:input
                                                wire:model="questions.{{ $questionIndex }}.options.{{ $optionIndex }}.score"
                                                type="number"
                                                min="0"
                                                max="9999"
                                                step="1"
                                                size="sm"
                                                placeholder="Pts"
                                            />
                                            @error('questions.'.$questionIndex.'.options.'.$optionIndex.'.score')
                                                <flux:text class="mt-1 text-sm text-red-600">{{ $message }}</flux:text>
                                            @enderror
                                        </div>

                                        <div class="w-full sm:w-28">
                                            <flux:checkbox wire:model="questions.{{ $questionIndex }}.options.{{ $optionIndex }}.is_correct" label="Correcta" />
                                        </div>
                                    @endif

                                    @if ($mode === \App\Enums\AnswerMode::ColorRanking)
                                        <div class="w-full sm:w-16">
                                            <input
                                                type="color"
                                                wire:model="questions.{{ $questionIndex }}.options.{{ $optionIndex }}.color"
                                                class="h-9 w-full cursor-pointer rounded-md border border-zinc-200 bg-white p-1 dark:border-zinc-700 dark:bg-zinc-800"
                                                title="Color"
                                            >
                                            @error('questions.'.$questionIndex.'.options.'.$optionIndex.'.color')
                                                <flux:text class="mt-1 text-xs text-red-600">{{ $message }}</flux:text>
                                            @enderror
                                        </div>
                                    @endif

                                    <flux:button
                                        size="sm"
                                        variant="ghost"
                                        icon="x-mark"
                                        wire:click="removeOption({{ $questionIndex }}, {{ $optionIndex }})"
                                    />
                                </div>

                                @if (in_array($mode, [\App\Enums\AnswerMode::Image, \App\Enums\AnswerMode::ColorRanking], true))
                                    <div class="mt-3 grid gap-3 sm:grid-cols-[1fr_auto] sm:items-start">
                                        <div>
                                            <label class="text-xs font-medium">
                                                {{ $mode === \App\Enums\AnswerMode::Image ? 'Imagen de la opción' : 'Imagen de la opción (opcional)' }}
                                            </label>
                                            <input
                                                type="file"
                                                wire:model="questions.{{ $questionIndex }}.options.{{ $optionIndex }}.image"
                                                accept="image/png,image/jpeg,image/webp"
                                                class="mt-1 block w-full text-xs text-zinc-600 file:me-2 file:rounded-md file:border-0 file:bg-zinc-100 file:px-2 file:py-1.5 file:text-xs file:font-medium file:text-zinc-700 hover:file:bg-zinc-200 dark:text-zinc-300 dark:file:bg-zinc-800 dark:file:text-zinc-200"
                                            >
                                            @error('questions.'.$questionIndex.'.options.'.$optionIndex.'.image')
                                                <flux:text class="mt-1 text-xs text-red-600">{{ $message }}</flux:text>
                                            @enderror
                                        </div>

                                        @if (! ($option['remove_image'] ?? false) || ($option['image'] ?? null))
                                            @if (($option['image'] ?? null) || ! empty($option['image_path']))
                                                <div class="relative w-fit">
                                                    <img src="{{ $optionImageUrl }}" alt="{{ $option['label'] }}" class="h-16 w-16 rounded-lg border border-zinc-200 object-cover dark:border-zinc-700">

                                                    @if ($option['image'] ?? null)
                                                        <flux:button
                                                            size="xs"
                                                            variant="ghost"
                                                            icon="x-mark"
                                                            class="absolute -end-2 -top-2"
                                                            wire:click="removeOptionUpload({{ $questionIndex }}, {{ $optionIndex }})"
                                                        />
                                                    @else
                                                        <flux:button
                                                            size="xs"
                                                            variant="ghost"
                                                            icon="x-mark"
                                                            class="absolute -end-2 -top-2"
                                                            wire:click="removeOptionImage({{ $questionIndex }}, {{ $optionIndex }})"
                                                        />
                                                    @endif
                                                </div>
                                            @elseif ($mode === \App\Enums\AnswerMode::ColorRanking)
                                                <div
                                                    class="h-16 w-16 rounded-lg border border-zinc-200 dark:border-zinc-700"
                                                    style="background-color: {{ $option['color'] ?? '#3b82f6' }}"
                                                ></div>
                                            @endif
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @endforeach
                        @error('questions.'.$questionIndex.'.options')
                            <flux:text class="text-sm text-red-600">{{ $message }}</flux:text>
                        @enderror
                    </div>
                @else
                    <div class="mt-4 rounded-lg bg-zinc-50 p-3 text-sm text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                        Este modo no usa opciones de respuesta.
                    </div>
                @endif
            </div>
        @endforeach
    </div>

    <div class="flex justify-end">
        <flux:button variant="primary" icon="check" wire:click="save">
            Guardar cuestionario
        </flux:button>
    </div>
</div>
