@props(['question', 'answer'])

@php
    $payload = $answer->answer ?? [];
    $options = $question->options->keyBy('id');
@endphp

<div class="space-y-2">
    <ol class="space-y-1">
        @forelse ($payload as $index => $optionId)
            @php $option = $options->get((int) $optionId); @endphp

            @if ($option)
                <li class="flex items-center gap-2 rounded-lg border border-zinc-200 bg-white p-2 text-sm dark:border-zinc-700 dark:bg-zinc-900">
                    <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-zinc-100 text-xs font-semibold text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">
                        {{ $index + 1 }}
                    </span>
                    <span>{{ $option->label }}</span>
                </li>
            @endif
        @empty
            <li class="text-sm text-zinc-500">Sin ordenamiento registrado.</li>
        @endforelse
    </ol>
</div>
