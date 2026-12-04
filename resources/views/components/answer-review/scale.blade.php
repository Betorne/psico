@props(['question', 'answer'])

@php
    $payload = $answer->answer ?? [];
    $value = (int) ($payload[0] ?? 0);
    $config = $question->resolvedConfig();
    $score = \App\Support\AnswerHandler::scoreScale($question, $value);
@endphp

<div class="space-y-2">
    <div class="flex flex-wrap items-center gap-2">
        <flux:badge size="sm" color="blue">Puntaje: {{ $score }}</flux:badge>

        @if ($config['reverse'] ?? false)
            <flux:badge size="sm" color="amber">Puntuación inversa</flux:badge>
        @endif
    </div>

    <div class="rounded-lg border border-zinc-200 bg-white p-3 dark:border-zinc-700 dark:bg-zinc-900">
        <flux:text>
            Valor seleccionado: <strong>{{ $value }}</strong>
            de {{ (int) ($config['min'] ?? 1) }} a {{ (int) ($config['max'] ?? 5) }}
        </flux:text>

        <flux:text class="mt-1 text-xs text-zinc-500">
            Puntaje aplicado: {{ $score }}
            @if ($config['reverse'] ?? false)
                · Se aplicó la puntuación inversa.
            @endif
        </flux:text>
    </div>
</div>
