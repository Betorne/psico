<?php

use App\Models\EvaluationType;
use App\Models\Question;
use App\Models\Questionnaire;
use Flux\Flux;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Cuestionario de evaluación')] class extends Component {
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
                ->map(fn (Question $question) => [
                    'id' => $question->id,
                    'text' => $question->text,
                    'options' => $question->options
                        ->map(fn ($option) => [
                            'id' => $option->id,
                            'label' => $option->label,
                            'score' => $option->score,
                        ])
                        ->values()
                        ->all(),
                ])
                ->values()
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
            'options' => [$this->blankOption(), $this->blankOption()],
        ];
    }

    private function blankOption(): array
    {
        return [
            'id' => null,
            'label' => '',
            'score' => 0,
        ];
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

    public function addOption(int $questionIndex): void
    {
        $this->questions[$questionIndex]['options'][] = $this->blankOption();
    }

    public function removeOption(int $questionIndex, int $optionIndex): void
    {
        unset($this->questions[$questionIndex]['options'][$optionIndex]);
        $this->questions[$questionIndex]['options'] = array_values($this->questions[$questionIndex]['options']);

        if ($this->questions[$questionIndex]['options'] === []) {
            $this->questions[$questionIndex]['options'][] = $this->blankOption();
        }
    }

    public function save(): void
    {
        $validated = $this->validate([
            'form.title' => ['required', 'string', 'max:255'],
            'form.instructions' => ['nullable', 'string', 'max:3000'],
            'form.is_active' => ['boolean'],
            'questions' => ['required', 'array', 'min:1'],
            'questions.*.text' => ['required', 'string', 'max:1000'],
            'questions.*.options' => ['required', 'array', 'min:2'],
            'questions.*.options.*.label' => ['required', 'string', 'max:255'],
            'questions.*.options.*.score' => ['required', 'integer', 'min:0', 'max:999'],
        ]);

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
            $question = null;

            if (! empty($questionData['id'])) {
                $question = $questionnaire->questions()->whereKey($questionData['id'])->first();
            }

            $question ??= new Question(['questionnaire_id' => $questionnaire->id]);

            $question->fill([
                'text' => $questionData['text'],
                'position' => $position,
            ])->save();

            $keptQuestions[] = $question->id;

            $keptOptions = [];

            foreach ($questionData['options'] as $optionPosition => $optionData) {
                $option = null;

                if (! empty($optionData['id'])) {
                    $option = $question->options()->whereKey($optionData['id'])->first();
                }

                $option ??= $question->options()->make();

                $option->fill([
                    'label' => $optionData['label'],
                    'score' => (int) $optionData['score'],
                    'position' => $optionPosition,
                ])->save();

                $keptOptions[] = $option->id;
            }

            $question->options()->whereNotIn('id', $keptOptions)->delete();
        }

        $questionnaire->questions()->whereNotIn('id', $keptQuestions)->delete();

        $type->items()->with('evaluation')->get()->each(
            fn ($item) => $item->evaluation?->refreshQuestionnaireTotals(),
        );

        unset($this->questionnaire);

        Flux::toast(variant: 'success', text: 'Cuestionario guardado correctamente.');
    }

    public function deleteQuestionnaire(): void
    {
        $this->questionnaire?->delete();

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

    public function totalMaxScore(): int
    {
        return (int) collect($this->questions)->sum(
            fn (array $question) => (int) collect($question['options'])->max('score'),
        );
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
                Define las preguntas del instrumento y escribe manualmente el puntaje de cada opción de respuesta.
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
            <flux:subheading>Cada pregunta tiene opciones de selección múltiple y puedes escribir el puntaje de cada una.</flux:subheading>
        </div>
        <flux:button icon="plus" wire:click="addQuestion">Agregar pregunta</flux:button>
    </div>

    <div class="flex flex-col gap-4">
        @foreach ($questions as $questionIndex => $question)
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

                <div class="mt-4 space-y-2 ps-8">
                    <div class="flex items-center justify-between">
                        <flux:text class="text-xs font-medium uppercase tracking-wide">Opciones de respuesta</flux:text>
                        <flux:button size="xs" variant="ghost" icon="plus" wire:click="addOption({{ $questionIndex }})">
                            Agregar opción
                        </flux:button>
                    </div>

                    @foreach ($question['options'] as $optionIndex => $option)
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center" wire:key="option-{{ $option['id'] ?? 'new-'.$questionIndex.'-'.$optionIndex }}">
                            <div class="flex-1">
                                <flux:input wire:model="questions.{{ $questionIndex }}.options.{{ $optionIndex }}.label" placeholder="Ej. No me siento triste" size="sm" required />
                                @error('questions.'.$questionIndex.'.options.'.$optionIndex.'.label')
                                    <flux:text class="mt-1 text-sm text-red-600">{{ $message }}</flux:text>
                                @enderror
                            </div>
                            <div class="w-full sm:w-28">
                                <flux:input
                                    wire:model="questions.{{ $questionIndex }}.options.{{ $optionIndex }}.score"
                                    type="number"
                                    min="0"
                                    max="999"
                                    step="1"
                                    size="sm"
                                    placeholder="Pts"
                                />
                                @error('questions.'.$questionIndex.'.options.'.$optionIndex.'.score')
                                    <flux:text class="mt-1 text-sm text-red-600">{{ $message }}</flux:text>
                                @enderror
                            </div>
                            <flux:button
                                size="sm"
                                variant="ghost"
                                icon="x-mark"
                                wire:click="removeOption({{ $questionIndex }}, {{ $optionIndex }})"
                            />
                        </div>
                    @endforeach
                    @error('questions.'.$questionIndex.'.options')
                        <flux:text class="text-sm text-red-600">{{ $message }}</flux:text>
                    @enderror
                </div>
            </div>
        @endforeach
    </div>

    <div class="flex justify-end">
        <flux:button variant="primary" icon="check" wire:click="save">
            Guardar cuestionario
        </flux:button>
    </div>
</div>
