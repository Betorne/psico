@props(['question', 'model', 'value' => [], 'seed' => null, 'currentRound' => 1])

@php
    $config = $question->resolvedConfig();
    $rounds = max(1, (int) ($config['rounds'] ?? 2));
    $current = min(max(1, (int) $currentRound), $rounds + 1);
    $completed = $current > $rounds;
    $options = $question->options->keyBy('id');

    $order = [];

    if (! $completed) {
        $order = is_array($value) && isset($value[$current]) && is_array($value[$current])
            ? array_values($value[$current])
            : \App\Support\AnswerHandler::orderedOptions($question, ($seed ?? '').':'.$current)->pluck('id')->all();
    }
@endphp

@if ($completed)
    <div class="rounded-xl border border-green-200 bg-green-50 p-4 text-center dark:border-green-900 dark:bg-green-950/40">
        <flux:icon.check class="mx-auto size-6 text-green-600" />
        <flux:text class="mt-1 text-sm font-medium text-green-700 dark:text-green-300">
            Ranking de colores completado.
        </flux:text>
        <flux:text class="text-xs text-green-600 dark:text-green-400">
            Registraste el orden de las {{ $rounds }} rondas.
        </flux:text>
    </div>
@else
    <div class="space-y-3">
        <div class="flex items-center justify-between">
            <flux:text class="text-sm font-medium">Ronda {{ $current }} de {{ $rounds }}</flux:text>
            <flux:badge size="sm" color="zinc">{{ count($order) }} colores</flux:badge>
        </div>

        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
            @foreach ($order as $index => $optionId)
                @php
                    $option = $options->get((int) $optionId);
                    $imageUrl = $option?->imageUrl();
                @endphp

                @if ($option)
                    <div
                        class="rounded-xl border border-zinc-200 bg-white p-2 dark:border-zinc-700 dark:bg-zinc-900"
                        wire:key="color-{{ $question->id }}-{{ $current }}-{{ $option->id }}"
                    >
                        <div class="flex items-center justify-between">
                            <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-zinc-100 text-xs font-semibold text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">
                                {{ $index + 1 }}
                            </span>

                            <div class="flex gap-1">
                                <flux:button
                                    size="xs"
                                    variant="ghost"
                                    icon="chevron-up"
                                    wire:click="moveRoundOption({{ $question->id }}, {{ $current }}, {{ $index }}, -1)"
                                    :disabled="$index === 0"
                                />
                                <flux:button
                                    size="xs"
                                    variant="ghost"
                                    icon="chevron-down"
                                    wire:click="moveRoundOption({{ $question->id }}, {{ $current }}, {{ $index }}, 1)"
                                    :disabled="$index === count($order) - 1"
                                />
                            </div>
                        </div>

                        <div
                            class="mt-2 flex aspect-square items-center justify-center overflow-hidden rounded-lg border border-zinc-200 dark:border-zinc-700"
                            style="background-color: {{ $option->color ?: '#d4d4d8' }}"
                        >
                            @if ($imageUrl)
                                <img src="{{ $imageUrl }}" alt="{{ $option->label }}" class="h-full w-full object-cover">
                            @endif
                        </div>

                        <flux:text class="mt-2 text-center text-xs font-medium">{{ $option->label }}</flux:text>
                    </div>
                @endif
            @endforeach
        </div>

        <div class="flex justify-end">
            <flux:button
                size="sm"
                variant="primary"
                icon="check"
                wire:click="confirmColorRound({{ $question->id }}, {{ $current }}, {{ $rounds }})"
            >
                {{ $current === $rounds ? 'Finalizar ranking' : 'Confirmar ronda '.$current }}
            </flux:button>
        </div>
    </div>
@endif
