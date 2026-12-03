<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-zinc-100 text-zinc-900 antialiased">
        <div class="mx-auto flex min-h-screen w-full max-w-3xl flex-col p-4 sm:p-8">
            <header class="mb-6 flex items-center gap-2">
                <x-app-logo-icon class="size-8 fill-current text-zinc-900" />
                <span class="text-lg font-semibold">{{ config('app.name', 'PsicoEval') }}</span>
            </header>

            <main class="flex-1">
                {{ $slot }}
            </main>

            <footer class="mt-8 text-center text-xs text-zinc-500">
                Cuestionario confidencial · Uso exclusivo del trabajador asignado
            </footer>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
