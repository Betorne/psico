@props(['question', 'answer'])

@php
    $payload = $answer->answer ?? [];
    $selected = $question->options->whereIn('id', $payload)->values();
    $score = (int) $selected->sum('score');
    $isCorrect = \App\Support\AnswerHandler::isCorrect($question, $payload);
@endphp

<div class="space-y-2">
    <div class="flex flex-wrap items-center gap-2">
        @if ($isCorrect !== null)
            <flux:badge size="sm" :color="$isCorrect ? 'green' : 'red'">
                {{ $isCorrect ? 'Correcta' : 'Incorrecta' }}
            </flux:badge>
        @endif

        <flux:badge size="sm" color="blue">Puntaje: {{ $score }}</flux:badge>
    </div>

    <ul class="space-y-1">
        @forelse ($selected as $option)
            <li class="flex items-center justify-between gap-3 rounded-lg border border-zinc-200 bg-white p-2 text-sm dark:border-zinc-700 dark:bg-zinc-900">
                <span>{{ $option->label }}</span>
                <span class="text-xs text-zinc-500">{{ $option->score }} pts</span>
            </li>
        @empty
            <li class="text-sm text-zinc-500">Sin opciones seleccionadas.</li>
        @endforelse
    </ul>
</div>
