@props(['question', 'answer'])

@php
    $payload = collect($answer->answer ?? [])->keyBy('round');
    $rounds = $payload->keys()->sort()->values();
    $options = $question->options->keyBy('id');
@endphp

<div class="space-y-2">
    @if ($rounds->isEmpty())
        <flux:text class="text-sm text-zinc-500">Sin ranking registrado.</flux:text>
    @else
        <div class="grid gap-3 md:grid-cols-2">
            @foreach ($rounds as $round)
                @php
                    $order = $payload->get($round)['order'] ?? [];
                    $groups = array_chunk($order, 2);
                @endphp

                <div class="rounded-lg border border-zinc-200 bg-white p-3 dark:border-zinc-700 dark:bg-zinc-900">
                    <flux:text class="mb-2 text-sm font-semibold">Ronda {{ $round }}</flux:text>

                    <div class="space-y-2">
                        @foreach ($groups as $groupIndex => $group)
                            @php
                                $firstPosition = $groupIndex * 2 + 1;
                                $lastPosition = $firstPosition + count($group) - 1;
                            @endphp

                            <div class="rounded border border-zinc-200 p-2 dark:border-zinc-700">
                                <flux:text class="text-[10px] uppercase tracking-wide text-zinc-500">
                                    {{ $firstPosition === $lastPosition ? 'Posición '.$firstPosition : 'Posiciones '.$firstPosition.'-'.$lastPosition }}
                                </flux:text>

                                <div class="mt-1 flex flex-wrap gap-2">
                                    @foreach ($group as $position => $optionId)
                                        @php
                                            $option = $options->get((int) $optionId);
                                            $imageUrl = $option?->imageUrl();
                                        @endphp

                                        <span class="flex items-center gap-2 rounded bg-zinc-100 px-2 py-1 text-xs dark:bg-zinc-800">
                                            @if ($imageUrl)
                                                <img src="{{ $imageUrl }}" alt="{{ $option->label }}" class="size-6 rounded object-cover">
                                            @else
                                                <span
                                                    class="size-3 shrink-0 rounded-full border border-zinc-300 dark:border-zinc-600"
                                                    style="background-color: {{ $option?->color ?: '#d4d4d8' }}"
                                                ></span>
                                            @endif

                                            {{ $firstPosition + $position }}. {{ $option?->label ?? '—' }}
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
