@props(['question', 'model', 'value' => null, 'seed' => null])

@php
    $options = \App\Support\AnswerHandler::orderedOptions($question, $seed);
    $config = $question->resolvedConfig();
@endphp

<flux:checkbox.group wire:model="{{ $model }}" class="space-y-2">
    @foreach ($options as $option)
        <flux:checkbox value="{{ $option->id }}" label="{{ $option->label }}" />
    @endforeach
</flux:checkbox.group>

<flux:text class="mt-2 text-xs text-zinc-500">
    Selecciona entre {{ max(1, (int) ($config['min'] ?? 1)) }} y {{ max(1, (int) ($config['max'] ?? 1)) }} opciones.
</flux:text>
