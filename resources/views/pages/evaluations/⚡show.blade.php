<?php

use App\Enums\EvaluationStatus;
use App\Enums\AnswerMode;
use App\Mail\QuestionnaireLinksMail;
use App\Models\Evaluation;
use App\Models\EvaluationItem;
use App\Models\Question;
use App\Models\QuestionnaireLink;
use App\Support\QuestionnaireResponder;
use Flux\Flux;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Detalle de evaluación')] class extends Component {
    public int $evaluationId;

    public array $results = [];

    public ?int $answeringItemId = null;

    public array $answers = [];

    public array $colorRounds = [];

    public string $psychologistNotes = '';

    public function mount(Evaluation $evaluation): void
    {
        $this->evaluationId = $evaluation->id;
        $this->psychologistNotes = $evaluation->psychologist_notes ?? '';
        $this->loadResults();
    }

    public function loadResults(): void
    {
        $this->results = $this->evaluation->items
            ->mapWithKeys(fn ($item) => [
                $item->id => [
                    'status' => $item->status->value,
                    'score' => $item->score,
                    'percentile' => $item->percentile,
                    'result' => $item->result ?? '',
                ],
            ])
            ->all();
    }

    #[Computed]
    public function evaluation(): Evaluation
    {
        return Evaluation::query()
            ->with([
                'company',
                'worker',
                'jobPosition',
                'group',
                'items.type.questionnaire.questions.options',
                'items.answers',
                'items.questionnaireLink',
            ])
            ->findOrFail($this->evaluationId);
    }

    #[Computed]
    public function answeringItem(): ?EvaluationItem
    {
        if (! $this->answeringItemId) {
            return null;
        }

        return EvaluationItem::query()
            ->with(['type.questionnaire.questions.options', 'answers'])
            ->find($this->answeringItemId);
    }

    public function openQuestionnaire(int $itemId): void
    {
        $item = EvaluationItem::query()
            ->with(['type.questionnaire.questions.options', 'answers'])
            ->findOrFail($itemId);

        $questionnaire = $item->type?->questionnaire;

        if (! $questionnaire) {
            Flux::toast(
                variant: 'danger',
                text: 'Este tipo de evaluación todavía no tiene un cuestionario configurado.',
            );

            return;
        }

        $this->answeringItemId = $item->id;

        $this->answers = $item->answers->isNotEmpty()
            ? []
            : QuestionnaireResponder::initialize($questionnaire, (string) $item->id);

        $this->colorRounds = $item->answers->isNotEmpty()
            ? []
            : $questionnaire->questions
                ->filter(fn (Question $question) => $question->mode() === AnswerMode::ColorRanking)
                ->mapWithKeys(fn (Question $question) => [$question->id => 1])
                ->all();

        Flux::modal('questionnaire-modal')->show();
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

    public function saveQuestionnaire(): void
    {
        $item = $this->answeringItem;

        if (! $item || ! $item->type?->questionnaire) {
            return;
        }

        if ($item->answers()->exists()) {
            Flux::toast(
                variant: 'danger',
                text: 'Las respuestas ya fueron enviadas y no pueden modificarse.',
            );

            return;
        }

        $questionnaire = $item->type->questionnaire;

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

        QuestionnaireResponder::persist($item, $questionnaire, $this->answers);

        unset($this->evaluation, $this->answeringItem);
        $this->answeringItemId = null;
        $this->answers = [];
        $this->colorRounds = [];
        $this->loadResults();

        Flux::modal('questionnaire-modal')->close();
        Flux::toast(variant: 'success', text: 'Cuestionario respondido. El total de la evaluación se actualizó.');
    }

    private function moveInArray(array &$items, int $index, int $direction): void
    {
        $target = $index + $direction;

        if (! isset($items[$index], $items[$target])) {
            return;
        }

        [$items[$index], $items[$target]] = [$items[$target], $items[$index]];
    }

    public function savePsychologistEvaluation(): void
    {
        $this->validate([
            'psychologistNotes' => ['nullable', 'string', 'max:5000'],
        ]);

        $this->evaluation->update([
            'psychologist_notes' => filled($this->psychologistNotes) ? $this->psychologistNotes : null,
            'psychologist_evaluated_at' => now(),
        ]);

        unset($this->evaluation);

        Flux::toast(variant: 'success', text: 'Evaluación del psicólogo guardada.');
    }

    public function generateCertificate(): void
    {
        $evaluation = $this->evaluation;

        if (! $evaluation->isCertificateReady()) {
            Flux::toast(
                variant: 'danger',
                text: 'Para generar el certificado, la evaluación debe estar completada y validada por el psicólogo.',
            );

            return;
        }

        $evaluation->issueCertificate();

        $this->redirectRoute('evaluations.certificate', $evaluation);
    }

    public function sendQuestionnaireLinks(): void
    {
        $evaluation = $this->evaluation;

        $items = $evaluation->items->filter(
            fn (EvaluationItem $item) => $item->type?->questionnaire !== null,
        );

        if ($items->isEmpty()) {
            Flux::toast(variant: 'danger', text: 'Esta evaluación no tiene cuestionarios asignados.');

            return;
        }

        $worker = $evaluation->worker;

        if (! $worker || ! filled($worker->email)) {
            Flux::toast(
                variant: 'danger',
                text: 'El trabajador no tiene un correo registrado. Actualiza sus datos antes de enviar los enlaces.',
            );

            return;
        }

        $links = [];

        foreach ($items as $item) {
            if ($item->questionnaireLink?->isSubmitted()) {
                continue;
            }

            $link = $item->questionnaireLink
                ?? new QuestionnaireLink(['evaluation_item_id' => $item->id]);

            $link->fill([
                'token' => Str::random(64),
                'expires_at' => now()->addDay(),
                'sent_at' => now(),
                'submitted_at' => null,
            ])->save();

            $links[] = $link->fresh(['item.type.questionnaire']);
        }

        if ($links === []) {
            Flux::toast(variant: 'danger', text: 'Todos los cuestionarios de esta evaluación ya fueron respondidos.');

            return;
        }

        try {
            Mail::to($worker->email)->send(
                new QuestionnaireLinksMail($evaluation->fresh(['worker']), $links),
            );
        } catch (\Throwable $exception) {
            report($exception);

            unset($this->evaluation);

            Flux::toast(
                variant: 'danger',
                text: 'Los enlaces se generaron, pero no se pudo enviar el correo. Revisa la configuración SMTP.',
            );

            return;
        }

        unset($this->evaluation);

        Flux::toast(
            variant: 'success',
            text: count($links).' enlace(s) de cuestionario enviados a '.$worker->email.'. Vigencia: 24 horas.',
        );
    }

    public function statusOptions(): array
    {
        return EvaluationStatus::options();
    }

    public function hasQuestionnaireItems(): bool
    {
        return $this->evaluation->items->contains(
            fn (EvaluationItem $item) => $item->type?->questionnaire !== null,
        );
    }

    public function questionnaireMaxScore(): float
    {
        if ($this->evaluation->questionnaire_max_score !== null) {
            return (float) $this->evaluation->questionnaire_max_score;
        }

        return (float) $this->evaluation->items
            ->filter(fn (EvaluationItem $item) => $item->type?->questionnaire !== null)
            ->sum(fn (EvaluationItem $item) => $item->type->questionnaire->maxScore());
    }

    public function saveResults(): void
    {
        $rules = [];

        foreach ($this->evaluation->items as $item) {
            $rules["results.{$item->id}.status"] = ['required', Rule::in(array_column(EvaluationStatus::cases(), 'value'))];
            $rules["results.{$item->id}.score"] = ['nullable', 'numeric', 'min:0', 'max:9999'];
            $rules["results.{$item->id}.percentile"] = ['nullable', 'integer', 'min:0', 'max:100'];
            $rules["results.{$item->id}.result"] = ['nullable', 'string', 'max:2000'];
        }

        $this->validate($rules);

        foreach ($this->evaluation->items as $item) {
            $data = $this->results[$item->id];
            $status = EvaluationStatus::from($data['status']);

            $item->update([
                'status' => $status,
                'score' => filled($data['score'] ?? null) ? $data['score'] : null,
                'percentile' => filled($data['percentile'] ?? null) ? $data['percentile'] : null,
                'result' => filled($data['result'] ?? null) ? $data['result'] : null,
                'completed_at' => $status === EvaluationStatus::Completed
                    ? ($item->completed_at ?? now())
                    : null,
            ]);
        }

        $evaluation = Evaluation::query()->with('items')->findOrFail($this->evaluationId);
        $allCompleted = $evaluation->items->every(fn ($item) => $item->status === EvaluationStatus::Completed);

        if ($allCompleted && $evaluation->status !== EvaluationStatus::Completed) {
            $evaluation->update(['status' => EvaluationStatus::Completed, 'completed_at' => now()]);
        } elseif (! $allCompleted && $evaluation->status === EvaluationStatus::Completed) {
            $evaluation->update(['status' => EvaluationStatus::InProgress, 'completed_at' => null]);
        }

        $evaluation->refreshQuestionnaireTotals();

        unset($this->evaluation);
        $this->loadResults();

        Flux::toast(variant: 'success', text: 'Resultados guardados correctamente.');
    }

    public function complete(): void
    {
        $evaluation = $this->evaluation;

        if (! $evaluation->items->every(fn ($item) => $item->status === EvaluationStatus::Completed)) {
            Flux::toast(
                variant: 'danger',
                text: 'Debes registrar el estado "Completada" en todas las pruebas antes de cerrar la evaluación.',
            );

            return;
        }

        $evaluation->update(['status' => EvaluationStatus::Completed, 'completed_at' => now()]);

        unset($this->evaluation);

        Flux::toast(variant: 'success', text: 'Evaluación marcada como completada.');
    }

    public function reopen(): void
    {
        $this->evaluation->update(['status' => EvaluationStatus::InProgress, 'completed_at' => null]);

        unset($this->evaluation);

        Flux::toast(variant: 'success', text: 'Evaluación reabierta.');
    }

    public function cancel(): void
    {
        $this->evaluation->update(['status' => EvaluationStatus::Cancelled, 'completed_at' => null]);

        unset($this->evaluation);

        Flux::toast(variant: 'success', text: 'Evaluación cancelada.');
    }

    public function destroy(): void
    {
        $this->evaluation->delete();

        $this->redirectRoute('evaluations.index', navigate: true);
    }
}; ?>

<div class="flex flex-col gap-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="flex flex-col gap-2">
                <flux:button variant="ghost" size="sm" icon="arrow-left" :href="route('evaluations.index')" wire:navigate class="-ms-2 w-fit">
                    Evaluaciones
                </flux:button>
                <div class="flex flex-wrap items-center gap-3">
                    <flux:heading size="xl">{{ $this->evaluation->code }}</flux:heading>
                    <flux:badge :color="$this->evaluation->status->color()">
                        {{ $this->evaluation->status->label() }}
                    </flux:badge>
                </div>
                <flux:text>
                    Generada el {{ $this->evaluation->created_at->format('d/m/Y H:i') }}
                    @if ($this->evaluation->scheduled_for)
                        · Programada para {{ $this->evaluation->scheduled_for->format('d/m/Y') }}
                    @endif
                </flux:text>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($this->evaluation->status === \App\Enums\EvaluationStatus::Completed)
                    <flux:button icon="arrow-path" wire:click="reopen">Reabrir</flux:button>
                @else
                    <flux:button variant="primary" icon="check" wire:click="complete">Marcar completada</flux:button>
                    <flux:button icon="no-symbol" wire:click="cancel" wire:confirm="¿Cancelar esta evaluación?">Cancelar</flux:button>
                @endif

                @if ($this->evaluation->isCertificateReady())
                    @if ($this->evaluation->certificate_code)
                        <flux:button
                            icon="document-check"
                            :href="route('evaluations.certificate', $this->evaluation)"
                            target="_blank"
                        >
                            Ver certificado
                        </flux:button>
                    @else
                        <flux:button icon="document-check" wire:click="generateCertificate">
                            Generar certificado
                        </flux:button>
                    @endif
                @endif

                <flux:button variant="danger" icon="trash" wire:click="destroy" wire:confirm="¿Eliminar definitivamente la evaluación {{ $this->evaluation->code }}?" />
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <flux:text class="text-xs uppercase tracking-wide">Empresa</flux:text>
                <flux:link :href="route('companies.show', $this->evaluation->company_id)" wire:navigate class="mt-1 block font-medium">
                    {{ $this->evaluation->company?->name }}
                </flux:link>
            </div>
            <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <flux:text class="text-xs uppercase tracking-wide">Trabajador</flux:text>
                <div class="mt-1 font-medium">{{ $this->evaluation->worker?->fullName() }}</div>
                <flux:text class="text-xs">
                    {{ $this->evaluation->worker?->document_type }} {{ $this->evaluation->worker?->document_number }}
                </flux:text>
            </div>
            <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <flux:text class="text-xs uppercase tracking-wide">Cargo</flux:text>
                <div class="mt-1 font-medium">{{ $this->evaluation->jobPosition?->name ?? 'Sin cargo' }}</div>
                <flux:text class="text-xs">{{ $this->evaluation->group?->name ?? 'Sin agrupación' }}</flux:text>
            </div>
            <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <flux:text class="text-xs uppercase tracking-wide">Avance</flux:text>
                <div class="mt-1 text-2xl font-semibold">{{ $this->evaluation->progress() }}%</div>
                <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-700">
                    <div class="h-full rounded-full bg-blue-600" style="width: {{ $this->evaluation->progress() }}%"></div>
                </div>
                <flux:text class="mt-1 text-xs">
                    {{ $this->evaluation->completedItems() }} de {{ $this->evaluation->items->count() }} pruebas completadas
                </flux:text>
            </div>
        </div>

        @if ($this->evaluation->notes)
            <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <flux:text class="text-xs uppercase tracking-wide">Observaciones</flux:text>
                <flux:text class="mt-1">{{ $this->evaluation->notes }}</flux:text>
            </div>
        @endif

        @if ($this->hasQuestionnaireItems())
            <div class="rounded-xl border border-zinc-200 dark:border-zinc-700">
                <div class="flex flex-col gap-4 border-b border-zinc-200 p-5 sm:flex-row sm:items-center sm:justify-between dark:border-zinc-700">
                    <div>
                        <flux:heading size="lg">Resultado de los cuestionarios</flux:heading>
                        <flux:subheading>Suma de los puntajes de todos los cuestionarios respondidos en esta evaluación.</flux:subheading>

                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            <flux:button size="sm" icon="envelope" wire:click="sendQuestionnaireLinks">
                                Enviar enlaces al trabajador
                            </flux:button>
                            <flux:text class="text-xs">
                                {{ $this->evaluation->worker?->email ?: 'Trabajador sin correo registrado' }}
                                · Los enlaces vencen 24 horas después de su creación.
                            </flux:text>
                        </div>
                    </div>
                    <div class="rounded-xl bg-zinc-100 px-5 py-3 text-center dark:bg-zinc-800">
                        <div class="text-3xl font-semibold">
                            {{ $this->evaluation->questionnaire_score !== null ? number_format((float) $this->evaluation->questionnaire_score, 2) : '—' }}
                        </div>
                        <flux:text class="text-xs">
                            de {{ number_format($this->questionnaireMaxScore(), 2) }} puntos posibles
                        </flux:text>
                    </div>
                </div>

                <div class="space-y-4 p-5">
                    <flux:textarea
                        wire:model="psychologistNotes"
                        label="Evaluación del psicólogo"
                        rows="4"
                        placeholder="Interpretación clínica, conclusiones y recomendaciones..."
                    />

                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <flux:text class="text-xs">
                            @if ($this->evaluation->psychologist_evaluated_at)
                                Evaluado por el psicólogo el {{ $this->evaluation->psychologist_evaluated_at->format('d/m/Y H:i') }}
                            @else
                                Pendiente de interpretación por el psicólogo.
                            @endif
                        </flux:text>
                        <flux:button variant="primary" icon="check" wire:click="savePsychologistEvaluation">
                            Guardar evaluación del psicólogo
                        </flux:button>
                    </div>
                </div>
            </div>
        @endif

        <form wire:submit="saveResults" class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
            <div class="flex flex-col gap-2 border-b border-zinc-200 p-5 sm:flex-row sm:items-center sm:justify-between dark:border-zinc-700">
                <div>
                    <flux:heading size="lg">Pruebas de la agrupación</flux:heading>
                    <flux:subheading>Registra el estado, puntaje y resultado de cada tipo de evaluación.</flux:subheading>
                </div>
                <flux:button type="submit" variant="primary" icon="check">Guardar resultados</flux:button>
            </div>

            <div class="overflow-x-auto">
                <flux:table>
                    <flux:table.columns>
                        <flux:table.column>Prueba</flux:table.column>
                        <flux:table.column>Estado</flux:table.column>
                        <flux:table.column>Puntaje</flux:table.column>
                        <flux:table.column>Percentil</flux:table.column>
                        <flux:table.column>Resultado</flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @foreach ($this->evaluation->items as $item)
                            <flux:table.row :key="$item->id">
                                <flux:table.cell class="align-top">
                                    <div class="flex min-w-48 flex-col">
                                        <span class="font-medium">{{ $item->type?->name }}</span>
                                        <flux:text class="text-xs">
                                            {{ $item->type?->code }} · {{ $item->type?->category }} · {{ $item->type?->duration_minutes }} min
                                        </flux:text>

                                        @if ($item->type?->questionnaire)
                                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                                <flux:button size="xs" icon="clipboard-document-check" wire:click="openQuestionnaire({{ $item->id }})">
                                                    {{ $item->answers->isEmpty() ? 'Responder cuestionario' : 'Ver respuestas' }}
                                                </flux:button>
                                                <flux:badge size="sm" color="{{ $item->answers->isEmpty() ? 'amber' : 'green' }}">
                                                    {{ $item->answers->count() }} / {{ $item->type->questionnaire->questions->count() }} respuestas
                                                </flux:badge>
                                            </div>

                                            @if ($item->questionnaireLink)
                                                <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                                                    @if ($item->questionnaireLink->isSubmitted())
                                                        <flux:badge size="sm" color="green">Enlace respondido</flux:badge>
                                                    @elseif ($item->questionnaireLink->isExpired())
                                                        <flux:badge size="sm" color="red">Enlace vencido</flux:badge>
                                                    @else
                                                        <flux:badge size="sm" color="blue">Enlace vigente</flux:badge>
                                                        <flux:link :href="$item->questionnaireLink->url()" target="_blank" class="text-xs">
                                                            Abrir enlace
                                                        </flux:link>
                                                        <flux:text class="text-xs">
                                                            Vence {{ $item->questionnaireLink->expires_at->format('d/m/Y H:i') }}
                                                        </flux:text>
                                                    @endif
                                                </div>
                                            @endif
                                        @else
                                            <flux:link
                                                :href="route('evaluation-types.questionnaire', $item->type)"
                                                wire:navigate
                                                class="mt-2 inline-flex items-center gap-1 text-xs"
                                            >
                                                <flux:icon.plus class="size-3" />
                                                Crear cuestionario
                                            </flux:link>
                                        @endif
                                    </div>
                                </flux:table.cell>
                                <flux:table.cell class="align-top">
                                    <flux:select wire:model="results.{{ $item->id }}.status" size="sm" class="min-w-36">
                                        @foreach ($this->statusOptions() as $value => $label)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                    </flux:select>
                                </flux:table.cell>
                                <flux:table.cell class="align-top">
                                    <flux:input wire:model="results.{{ $item->id }}.score" type="number" step="0.01" min="0" max="9999" size="sm" class="w-24" placeholder="Puntaje" />
                                </flux:table.cell>
                                <flux:table.cell class="align-top">
                                    <flux:input wire:model="results.{{ $item->id }}.percentile" type="number" min="0" max="100" size="sm" class="w-24" placeholder="0-100" />
                                </flux:table.cell>
                                <flux:table.cell class="align-top">
                                    <flux:input wire:model="results.{{ $item->id }}.result" size="sm" class="min-w-64" placeholder="Interpretación del resultado..." />
                                </flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>
            </div>
        </form>

        <flux:modal name="questionnaire-modal" class="md:w-[44rem]">
            <div class="space-y-6">
                @php
                    $questionnaire = $this->answeringItem?->type?->questionnaire;
                    $answersByQuestion = $this->answeringItem?->answers->keyBy('question_id') ?? collect();
                @endphp

                <div>
                    <flux:heading size="lg">{{ $this->answeringItem?->type?->name }}</flux:heading>
                    <flux:subheading>{{ $questionnaire?->title }}</flux:subheading>
                    @if ($questionnaire?->instructions)
                        <flux:text class="mt-2">{{ $questionnaire->instructions }}</flux:text>
                    @endif

                    @if ($answersByQuestion->isNotEmpty())
                        <flux:badge size="sm" color="green" class="mt-2">
                            Respuestas enviadas · solo lectura
                        </flux:badge>
                    @endif
                </div>

                <div class="max-h-[55vh] space-y-4 overflow-y-auto pe-2">
                    @foreach ($questionnaire?->questions ?? [] as $question)
                        <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                            <div class="mb-3 flex flex-wrap items-center gap-2">
                                <flux:text class="font-medium">{{ $loop->iteration }}. {{ $question->text }}</flux:text>
                                <flux:badge size="sm" color="zinc">{{ $question->mode()->label() }}</flux:badge>
                            </div>

                            <x-question-image :question="$question" class="mb-3" />

                            @if ($answersByQuestion->has($question->id))
                                <x-dynamic-component
                                    :component="$question->mode()->reviewView()"
                                    :question="$question"
                                    :answer="$answersByQuestion->get($question->id)"
                                />
                            @else
                                <x-dynamic-component
                                    :component="$question->mode()->answerView()"
                                    :question="$question"
                                    :model="'answers.'.$question->id"
                                    :value="$answers[$question->id] ?? null"
                                    :seed="(string) $this->answeringItem?->id"
                                    :current-round="$colorRounds[$question->id] ?? 1"
                                />

                                @foreach ($this->errorsForQuestion($question->id) as $message)
                                    <flux:text class="mt-2 text-sm text-red-600">{{ $message }}</flux:text>
                                @endforeach
                            @endif
                        </div>
                    @endforeach
                </div>

                @error('answers')
                    <flux:text class="text-sm text-red-600">{{ $message }}</flux:text>
                @enderror

                <div class="flex justify-end gap-2">
                    <flux:modal.close>
                        <flux:button variant="ghost">
                            {{ $answersByQuestion->isNotEmpty() ? 'Cerrar' : 'Cancelar' }}
                        </flux:button>
                    </flux:modal.close>

                    @if ($answersByQuestion->isEmpty())
                        <flux:button variant="primary" icon="check" wire:click="saveQuestionnaire">
                            Guardar respuestas
                        </flux:button>
                    @endif
                </div>
            </div>
        </flux:modal>
</div>
