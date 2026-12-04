@props(['question', 'model', 'value' => [], 'seed' => null])

@php
    $options = $question->options->keyBy('id');
    $order = is_array($value) && $value !== []
        ? array_values($value)
        : \App\Support\AnswerHandler::orderedOptions($question, $seed)->pluck('id')->all();
@endphp

<div class="space-y-2">
    @foreach ($order as $index => $optionId)
        @php $option = $options->get((int) $optionId); @endphp

        @if ($option)
            <div
                class="flex items-center gap-2 rounded-lg border border-zinc-200 bg-white p-2 dark:border-zinc-700 dark:bg-zinc-900"
                wire:key="order-{{ $question->id }}-{{ $option->id }}"
            >
                <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-zinc-100 text-xs font-semibold text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">
                    {{ $index + 1 }}
                </span>
                <span class="flex-1 text-sm">{{ $option->label }}</span>
                <flux:button
                    size="xs"
                    variant="ghost"
                    icon="chevron-up"
                    wire:click="moveOption({{ $question->id }}, {{ $index }}, -1)"
                    :disabled="$index === 0"
                />
                <flux:button
                    size="xs"
                    variant="ghost"
                    icon="chevron-down"
                    wire:click="moveOption({{ $question->id }}, {{ $index }}, 1)"
                    :disabled="$index === count($order) - 1"
                />
            </div>
        @endif
    @endforeach
</div>

<flux:text class="mt-2 text-xs text-zinc-500">
    Usa las flechas para ordenar de mayor a menor preferencia.
</flux:text>
