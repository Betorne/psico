@props(['question', 'model', 'value' => null, 'seed' => null])

@php
    $config = $question->resolvedConfig();
    $min = (int) ($config['min'] ?? 1);
    $max = (int) ($config['max'] ?? 5);
    $current = $value !== null && $value !== '' ? (int) $value : $min;
@endphp

<div class="space-y-3">
    <div class="flex items-center justify-between text-xs text-zinc-500">
        <span>{{ $min }}</span>
        <span class="text-lg font-semibold text-zinc-900 dark:text-white">{{ $current }}</span>
        <span>{{ $max }}</span>
    </div>

    <input
        type="range"
        min="{{ $min }}"
        max="{{ $max }}"
        step="1"
        value="{{ $current }}"
        wire:model.live="{{ $model }}"
        class="w-full accent-blue-600"
    />
</div>
