<?php

use App\Enums\AnswerMode;
use App\Models\Question;
use App\Models\QuestionnaireLink;
use App\Support\QuestionnaireResponder;
use Flux\Flux;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Cuestionario psicológico')] #[Layout('layouts.public')] class extends Component {
    public string $token;

    public array $answers = [];

    public array $colorRounds = [];

    public function mount(string $token): void
    {
        $this->token = $token;

        $link = $this->link;

        if (! $link) {
            abort(404);
        }

        if ($link->canBeAnswered()) {
            $questionnaire = $link->item->type?->questionnaire;

            if ($questionnaire) {
                $this->answers = QuestionnaireResponder::initialize($questionnaire, $this->token);
                $this->colorRounds = $this->initialColorRounds($questionnaire);
            }
        }
    }

    #[Computed]
    public function link(): ?QuestionnaireLink
    {
        return QuestionnaireLink::query()
            ->with([
                'item.type.questionnaire.questions.options',
                'item.answers',
                'item.evaluation.worker',
            ])
            ->where('token', $this->token)
            ->first();
    }

    private function initialColorRounds($questionnaire): array
    {
        return $questionnaire->questions
            ->filter(fn (Question $question) => $question->mode() === AnswerMode::ColorRanking)
            ->mapWithKeys(fn (Question $question) => [$question->id => 1])
            ->all();
    }

    public function confirmColorRound(int $questionId, int $round, int $rounds): void
    {
        $current = (int) ($this->colorRounds[$questionId] ?? 1);

        if ($current !== $round) {
            return;
        }

        $this->colorRounds[$questionId] = $round >= $rounds ? $rounds + 1 : $round + 1;
    }

    public function moveOption(int $questionId, int $index, int $direction): void
    {
        $items = $this->answers[$questionId] ?? [];

        if (! is_array($items)) {
            return;
        }

        $this->moveInArray($items, $index, $direction);

        $this->answers[$questionId] = array_values($items);
    }

    public function moveRoundOption(int $questionId, int $round, int $index, int $direction): void
    {
        $items = $this->answers[$questionId][$round] ?? [];

        if (! is_array($items)) {
            return;
        }

        $this->moveInArray($items, $index, $direction);

        $this->answers[$questionId][$round] = array_values($items);
    }

    public function errorsForQuestion(int $questionId): array
    {
        $prefix = 'answers.'.$questionId;

        return collect($this->getErrorBag()->getMessages())
            ->filter(fn ($messages, $key) => $key === $prefix || str_starts_with($key, $prefix.'.'))
            ->flatten()
            ->unique()
            ->values()
            ->all();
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

        if ($item->answers()->exists()) {
            Flux::toast(
                variant: 'danger',
                text: 'Las respuestas de este cuestionario ya fueron registradas y no pueden modificarse.',
            );

            return;
        }

        $this->validate(
            QuestionnaireResponder::rules($questionnaire),
            QuestionnaireResponder::messages($questionnaire),
        );

        $pendingColorQuestion = $questionnaire->questions->first(function (Question $question) {
            if ($question->mode() !== AnswerMode::ColorRanking) {
                return false;
            }

            $rounds = max(1, (int) ($question->resolvedConfig()['rounds'] ?? 2));

            return (int) ($this->colorRounds[$question->id] ?? 1) <= $rounds;
        });

        if ($pendingColorQuestion) {
            $this->addError('answers', 'Debes completar todas las rondas del ranking de colores.');

            return;
        }

        $allowedQuestionIds = $questionnaire->questions->pluck('id')->map(fn ($id) => (int) $id)->all();

        foreach (array_keys($this->answers) as $questionId) {
            if (! in_array((int) $questionId, $allowedQuestionIds, true)) {
                $this->addError('answers', 'Las respuestas no corresponden a este cuestionario.');

                return;
            }
        }

        QuestionnaireResponder::persist($item, $questionnaire, $this->answers, $link);

        $this->answers = [];
        $this->colorRounds = [];
        unset($this->link);

        Flux::toast(variant: 'success', text: 'Tus respuestas fueron registradas correctamente.');
    }

    private function moveInArray(array &$items, int $index, int $direction): void
    {
        $target = $index + $direction;

        if (! isset($items[$index], $items[$target])) {
            return;
        }

        [$items[$index], $items[$target]] = [$items[$target], $items[$index]];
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
                    <div class="mb-3 flex flex-wrap items-center gap-2">
                        <flux:text class="font-medium">{{ $loop->iteration }}. {{ $question->text }}</flux:text>
                        <flux:badge size="sm" color="zinc">{{ $question->mode()->label() }}</flux:badge>
                    </div>

                    <x-question-image :question="$question" class="mb-3" />

                    <x-dynamic-component
                        :component="$question->mode()->answerView()"
                        :question="$question"
                        :model="'answers.'.$question->id"
                        :value="$answers[$question->id] ?? null"
                        :seed="$this->token"
                        :current-round="$colorRounds[$question->id] ?? 1"
                    />

                    @foreach ($this->errorsForQuestion($question->id) as $message)
                        <flux:text class="mt-2 text-sm text-red-600">{{ $message }}</flux:text>
                    @endforeach
                </div>
            @endforeach

            @error('answers')
                <flux:text class="text-sm text-red-600">{{ $message }}</flux:text>
            @enderror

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
