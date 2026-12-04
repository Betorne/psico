@props(['question', 'answer'])

@php
    $payload = $answer->answer ?? [];
@endphp

<div class="space-y-2">
    <div class="rounded-lg border border-zinc-200 bg-white p-3 dark:border-zinc-700 dark:bg-zinc-900">
        <flux:text class="whitespace-pre-line">{{ $payload[0] ?? 'Sin respuesta' }}</flux:text>
    </div>
</div>
