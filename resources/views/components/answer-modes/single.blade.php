@props(['question', 'model', 'value' => null, 'seed' => null])

@php
    $options = \App\Support\AnswerHandler::orderedOptions($question, $seed);
@endphp

<flux:radio.group wire:model="{{ $model }}" class="space-y-2">
    @foreach ($options as $option)
        <flux:radio value="{{ $option->id }}" label="{{ $option->label }}" />
    @endforeach
</flux:radio.group>
