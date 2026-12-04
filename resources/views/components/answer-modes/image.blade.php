@props(['question', 'model', 'value' => null, 'seed' => null])

@php
    $options = \App\Support\AnswerHandler::orderedOptions($question, $seed);
@endphp

<div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
    @foreach ($options as $option)
        @php $imageUrl = $option->imageUrl(); @endphp

        <label class="group cursor-pointer" wire:key="image-{{ $question->id }}-{{ $option->id }}">
            <input
                type="radio"
                wire:model="{{ $model }}"
                value="{{ $option->id }}"
                class="peer sr-only"
            >

            <div class="overflow-hidden rounded-xl border border-zinc-200 bg-white transition peer-checked:border-blue-500 peer-checked:ring-2 peer-checked:ring-blue-500 dark:border-zinc-700 dark:bg-zinc-900">
                <div class="flex aspect-square items-center justify-center bg-zinc-50 dark:bg-zinc-800">
                    @if ($imageUrl)
                        <img src="{{ $imageUrl }}" alt="{{ $option->label }}" class="h-full w-full object-cover">
                    @else
                        <span class="text-xs text-zinc-400">Sin imagen</span>
                    @endif
                </div>

                <div class="p-2 text-center text-xs font-medium">
                    {{ $option->label }}
                </div>
            </div>
        </label>
    @endforeach
</div>
