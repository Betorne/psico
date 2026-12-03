<?php

use App\Enums\EvaluationStatus;
use App\Models\EvaluationAnswer;
use App\Models\QuestionnaireLink;
use App\Models\QuestionOption;
use Flux\Flux;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Cuestionario psicológico')] #[Layout('layouts.public')] class extends Component {
    public string $token;

    public array $answers = [];

    public function mount(string $token): void
    {
        $this->token = $token;

        $link = $this->link;

        if (! $link) {
            abort(404);
        }

        if ($link->canBeAnswered()) {
            $this->answers = $link->item->answers
                ->mapWithKeys(fn (EvaluationAnswer $answer) => [
                    $answer->question_id => (string) $answer->question_option_id,
                ])
                ->all();
        }
    }

    #[Computed]
    public function link(): ?QuestionnaireLink
    {
        return QuestionnaireLink::query()
            ->with([
                'item.type.questionnaire.questions.options',
                'item.answers',
                'item.evaluation',
            ])
            ->where('token', $this->token)
            ->first();
    }

    public function submit(): void
    {
        $link = $this->link;

        if (! $link || ! $link->canBeAnswered()) {
            Flux::toast(
                variant: 'danger',
                text: 'Este enlace ya no está vigente para responder.',
            );

            return;
        }

        $item = $link->item;
        $questionnaire = $item->type?->questionnaire;

        if (! $questionnaire) {
            abort(404);
        }

        $rules = [];

        foreach ($questionnaire->questions as $question) {
            $rules["answers.{$question->id}"] = [
                'required',
                Rule::exists('question_options', 'id')
                    ->where(fn ($query) => $query->where('question_id', $question->id)),
            ];
        }

        $this->validate($rules, [
            'answers.*.required' => 'Debes seleccionar una respuesta para cada pregunta.',
        ]);

        $total = 0;

        foreach ($questionnaire->questions as $question) {
            $option = QuestionOption::query()->findOrFail($this->answers[$question->id]);

            $total += $option->score;

            EvaluationAnswer::query()->updateOrCreate(
                [
                    'evaluation_item_id' => $item->id,
                    'question_id' => $question->id,
                ],
                [
                    'question_option_id' => $option->id,
                    'score' => $option->score,
                ],
            );
        }

        $max = $questionnaire->maxScore();

        $item->update([
            'status' => EvaluationStatus::Completed,
            'score' => $total,
            'result' => "Puntaje total del cuestionario: {$total} / {$max}.",
            'completed_at' => now(),
        ]);

        $link->update(['submitted_at' => now()]);

        $evaluation = $item->evaluation;
        $allCompleted = $evaluation->items()
            ->get()
            ->every(fn ($item) => $item->status === EvaluationStatus::Completed);

        if ($allCompleted && $evaluation->status !== EvaluationStatus::Completed) {
            $evaluation->update(['status' => EvaluationStatus::Completed, 'completed_at' => now()]);
        }

        $evaluation->refreshQuestionnaireTotals();

        $this->answers = [];
        unset($this->link);

        Flux::toast(variant: 'success', text: 'Tus respuestas fueron registradas correctamente.');
    }
}; ?>

<div class="flex flex-col gap-6">
    @if (! $this->link)
        <div class="rounded-xl border border-zinc-200 bg-white p-8 text-center">
            <flux:heading size="lg">Enlace no encontrado</flux:heading>
            <flux:text class="mt-2">Verifica que hayas abierto el enlace correcto enviado a tu correo.</flux:text>
        </div>
    @elseif ($this->link->isSubmitted())
        <div class="rounded-xl border border-green-200 bg-white p-8 text-center">
            <div class="mx-auto mb-4 flex size-12 items-center justify-center rounded-full bg-green-100">
                <flux:icon.check class="size-7 text-green-600" />
            </div>
            <flux:heading size="lg">Cuestionario respondido</flux:heading>
            <flux:text class="mt-2">
                Tus respuestas de <strong>{{ $this->link->item->type?->name }}</strong> ya fueron registradas.
                Gracias por completar el cuestionario.
            </flux:text>
        </div>
    @elseif ($this->link->isExpired())
        <div class="rounded-xl border border-amber-200 bg-white p-8 text-center">
            <div class="mx-auto mb-4 flex size-12 items-center justify-center rounded-full bg-amber-100">
                <flux:icon.clock class="size-7 text-amber-600" />
            </div>
            <flux:heading size="lg">Enlace vencido</flux:heading>
            <flux:text class="mt-2">
                Este enlace tenía una vigencia de 24 horas y ya expiró. Solicita un nuevo enlace al área de Recursos Humanos.
            </flux:text>
        </div>
    @else
        <div class="rounded-xl border border-zinc-200 bg-white p-6 sm:p-8">
            <div class="flex flex-col gap-2">
                <flux:badge size="sm" color="blue" class="w-fit">{{ $this->link->item->type?->code }}</flux:badge>
                <flux:heading size="xl">{{ $this->link->item->type?->name }}</flux:heading>
                <flux:text>{{ $this->link->item->type?->questionnaire?->title }}</flux:text>
                <flux:text class="text-sm">
                    Trabajador: <strong>{{ $this->link->item->evaluation->worker?->fullName() }}</strong>
                    · Evaluación {{ $this->link->item->evaluation->code }}
                </flux:text>
            </div>

            @if ($this->link->item->type?->questionnaire?->instructions)
                <div class="mt-5 rounded-lg bg-zinc-50 p-4">
                    <flux:text class="text-sm">{{ $this->link->item->type->questionnaire->instructions }}</flux:text>
                </div>
            @endif

            <div class="mt-4 flex items-center gap-2 text-xs text-zinc-500">
                <flux:icon.clock class="size-4" />
                <span>Disponible hasta el {{ $this->link->expires_at->format('d/m/Y H:i') }}</span>
            </div>
        </div>

        <form wire:submit="submit" class="space-y-4">
            @foreach ($this->link->item->type->questionnaire->questions as $question)
                <div class="rounded-xl border border-zinc-200 bg-white p-5">
                    <flux:text class="mb-3 font-medium">{{ $loop->iteration }}. {{ $question->text }}</flux:text>

                    <flux:radio.group wire:model="answers.{{ $question->id }}" class="space-y-2">
                        @foreach ($question->options as $option)
                            <flux:radio
                                value="{{ $option->id }}"
                                label="{{ $option->label }}"
                            />
                        @endforeach
                    </flux:radio.group>

                    @error('answers.'.$question->id)
                        <flux:text class="mt-2 text-sm text-red-600">{{ $message }}</flux:text>
                    @enderror
                </div>
            @endforeach

            <div class="flex flex-col items-center gap-3 rounded-xl border border-zinc-200 bg-white p-5">
                <flux:text class="text-center text-sm">
                    Al enviar, confirmas que tus respuestas son personales y corresponden a tu situación actual.
                </flux:text>
                <flux:button type="submit" variant="primary" icon="paper-airplane" class="w-full sm:w-auto">
                    Enviar respuestas
                </flux:button>
            </div>
        </form>
    @endif
</div>
