@props(['question', 'class' => ''])

@php
    $url = $question->imageUrl();
@endphp

@if ($url)
    <img
        src="{{ $url }}"
        alt="Imagen del enunciado"
        class="max-h-72 w-auto rounded-lg border border-zinc-200 object-contain dark:border-zinc-700 {{ $class }}"
    >
@endif
