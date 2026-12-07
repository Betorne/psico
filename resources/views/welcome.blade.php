<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="description" content="PsicoEval: plataforma multi-empresa para gestionar evaluaciones psicológicas, cuestionarios, revisión profesional y certificados.">
        <title>Inicio - {{ config('app.name', 'PsicoEval') }}</title>
        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-white text-zinc-900 antialiased dark:bg-zinc-900 dark:text-zinc-100">
        <header class="mx-auto flex max-w-5xl items-center justify-between px-5 py-5 sm:px-8">
            <a href="{{ route('home') }}" class="flex items-center gap-2 font-semibold">
                <span class="flex size-8 items-center justify-center rounded-lg bg-zinc-900 text-white dark:bg-white dark:text-zinc-900">P</span>
                {{ config('app.name', 'PsicoEval') }}
            </a>

            <nav class="flex items-center gap-3 text-sm">
                @auth
                    <a href="{{ route('dashboard') }}" class="rounded-lg bg-zinc-900 px-4 py-2 font-medium text-white hover:bg-zinc-800 dark:bg-white dark:text-zinc-900 dark:hover:bg-zinc-200">
                        Ir al dashboard
                    </a>
                @else
                    @if (Route::has('login'))
                        <a href="{{ route('login') }}" class="rounded-lg px-4 py-2 font-medium text-zinc-700 hover:bg-zinc-100 dark:text-zinc-200 dark:hover:bg-zinc-800">
                            Iniciar sesión
                        </a>
                    @endif

                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="rounded-lg bg-zinc-900 px-4 py-2 font-medium text-white hover:bg-zinc-800 dark:bg-white dark:text-zinc-900 dark:hover:bg-zinc-200">
                            Crear cuenta
                        </a>
                    @endif
                @endauth
            </nav>
        </header>

        <main class="mx-auto max-w-5xl px-5 sm:px-8">
            <section class="flex flex-col gap-5 py-12 sm:py-16">
                <p class="w-fit rounded-full border border-zinc-200 px-3 py-1 text-xs font-medium text-zinc-500 dark:border-zinc-700 dark:text-zinc-400">
                    Evaluación psicológica multi-empresa
                </p>

                <h1 class="text-4xl font-semibold tracking-tight sm:text-5xl">
                    Gestión psicológica clara para empresas y equipos
                </h1>

                <p class="max-w-2xl text-lg text-zinc-600 dark:text-zinc-300">
                    {{ config('app.name', 'PsicoEval') }} es una plataforma para administrar varias empresas, trabajadores y cargos,
                    aplicar baterías de evaluación, recoger respuestas seguras, revisar resultados profesionalmente
                    y emitir certificados validados por un psicólogo.
                </p>

                <div class="mt-2 flex flex-col gap-3 sm:flex-row">
                    @auth
                        <a href="{{ route('dashboard') }}" class="rounded-lg bg-zinc-900 px-5 py-3 text-center font-medium text-white hover:bg-zinc-800 dark:bg-white dark:text-zinc-900 dark:hover:bg-zinc-200">
                            Ir al dashboard
                        </a>
                    @else
                        @if (Route::has('login'))
                            <a href="{{ route('login') }}" class="rounded-lg bg-zinc-900 px-5 py-3 text-center font-medium text-white hover:bg-zinc-800 dark:bg-white dark:text-zinc-900 dark:hover:bg-zinc-200">
                                Iniciar sesión
                            </a>
                        @endif

                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="rounded-lg border border-zinc-300 px-5 py-3 text-center font-medium text-zinc-900 hover:bg-zinc-100 dark:border-zinc-700 dark:text-zinc-100 dark:hover:bg-zinc-800">
                                Crear cuenta
                            </a>
                        @endif
                    @endauth
                </div>
            </section>

            <section class="py-10">
                <h2 class="text-xl font-semibold">¿Qué permite hacer {{ config('app.name', 'PsicoEval') }}?</h2>
                <p class="mt-1 max-w-2xl text-sm text-zinc-600 dark:text-zinc-300">
                    Una evaluación multi-empresa completa, desde la preparación hasta el informe final.
                </p>

                <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                        <h3 class="font-medium">Multi-empresa y trabajadores</h3>
                        <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">
                            Administra varias empresas, trabajadores, RUT/DNI, correos y agrupaciones de evaluación.
                            Los cargos y las agrupaciones pueden ser globales y usarse en distintas empresas para optimizar datos.
                        </p>
                    </div>

                    <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                        <h3 class="font-medium">Baterías y tipos de evaluación</h3>
                        <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">
                            Combina pruebas psicológicas, entrevistas, laborales e inteligencia; gestiona puntajes, percentiles y resultados.
                        </p>
                    </div>

                    <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                        <h3 class="font-medium">Cuestionarios con varios modos de respuesta</h3>
                        <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">
                            Selección única, selección de imagen, selección múltiple, ordenamiento, ranking de colores por rondas, escala numérica inversa y texto libre.
                        </p>
                    </div>

                    <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                        <h3 class="font-medium">Preguntas con foto e imágenes</h3>
                        <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">
                            Agrega una imagen al enunciado y sube imágenes para opciones de respuesta; el ordenamiento y el ranking de colores pueden mostrar tarjetas visuales.
                        </p>
                    </div>

                    <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                        <h3 class="font-medium">Respuestas seguras e inmutables</h3>
                        <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">
                            Enlaces públicos con vencimiento de 24 horas, validación en servidor, respuestas ordenadas y sin enviar puntajes ni respuestas correctas al navegador.
                        </p>
                    </div>

                    <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                        <h3 class="font-medium">Revisión y certificación</h3>
                        <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">
                            Revisión profesional por modo, puntaje, acierto, escala inversa, rondas y respuesta completa; certificado con firma digital del psicólogo.
                        </p>
                    </div>
                </div>
            </section>

            <section class="py-10">
                <div class="rounded-2xl border border-zinc-200 p-6 dark:border-zinc-700">
                    <h2 class="text-xl font-semibold">Acceso al sistema</h2>
                    <p class="mt-2 max-w-2xl text-sm text-zinc-600 dark:text-zinc-300">
                        @auth
                            Ya has iniciado sesión. Puedes continuar directamente en tu dashboard.
                        @else
                            Inicia sesión con tu correo y contraseña o crea una cuenta. Una vez autenticado, accedes al dashboard para gestionar empresas, evaluaciones y configuración psicológica.
                        @endauth
                    </p>

                    <div class="mt-5 flex flex-col gap-3 sm:flex-row">
                        @auth
                            <a href="{{ route('dashboard') }}" class="rounded-lg bg-zinc-900 px-5 py-3 text-center text-sm font-medium text-white hover:bg-zinc-800 dark:bg-white dark:text-zinc-900 dark:hover:bg-zinc-200">
                                Ir al dashboard
                            </a>
                        @else
                            @if (Route::has('login'))
                                <a href="{{ route('login') }}" class="rounded-lg bg-zinc-900 px-5 py-3 text-center text-sm font-medium text-white hover:bg-zinc-800 dark:bg-white dark:text-zinc-900 dark:hover:bg-zinc-200">
                                    Iniciar sesión
                                </a>
                            @endif

                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="rounded-lg border border-zinc-300 px-5 py-3 text-center text-sm font-medium text-zinc-900 hover:bg-zinc-100 dark:border-zinc-700 dark:text-zinc-100 dark:hover:bg-zinc-800">
                                    Crear cuenta
                                </a>
                            @endif
                        @endauth
                    </div>
                </div>
            </section>
        </main>

        <footer class="mx-auto max-w-5xl px-5 py-8 text-xs text-zinc-500 dark:text-zinc-400 sm:px-8">
            {{ config('app.name', 'PsicoEval') }} · Evaluación psicológica profesional · Español
        </footer>

        @fluxScripts
    </body>
</html>
