@props(['question', 'answer'])

@php
    $payload = $answer->answer ?? [];
    $optionId = (int) ($payload[0] ?? $answer->question_option_id);
    $option = $question->options->firstWhere('id', $optionId);
    $isCorrect = \App\Support\AnswerHandler::isCorrect($question, $payload);
    $imageUrl = $option?->imageUrl();
@endphp

<div class="space-y-2">
    <div class="flex flex-wrap items-center gap-2">
        @if ($isCorrect !== null)
            <flux:badge size="sm" :color="$isCorrect ? 'green' : 'red'">
                {{ $isCorrect ? 'Correcta' : 'Incorrecta' }}
            </flux:badge>
        @endif

        <flux:badge size="sm" color="blue">Puntaje: {{ (int) ($option?->score ?? 0) }}</flux:badge>
    </div>

    <div class="rounded-lg border border-zinc-200 bg-white p-3 dark:border-zinc-700 dark:bg-zinc-900">
        @if ($imageUrl)
            <img src="{{ $imageUrl }}" alt="{{ $option->label }}" class="max-h-56 w-auto rounded-lg object-contain">
        @endif

        <flux:text class="mt-2 font-medium">{{ $option?->label ?? 'Sin respuesta' }}</flux:text>
    </div>
</div>
