<?php

use App\Enums\EvaluationStatus;
use App\Models\Company;
use App\Models\Evaluation;
use App\Models\EvaluationGroup;
use App\Models\EvaluationType;
use App\Models\Worker;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Panel de control')] class extends Component {
    #[Computed]
    public function stats(): array
    {
        return [
            'companies' => Company::query()->where('is_active', true)->count(),
            'workers' => Worker::query()->where('is_active', true)->count(),
            'types' => EvaluationType::query()->where('is_active', true)->count(),
            'groups' => EvaluationGroup::query()->where('is_active', true)->count(),
            'evaluations' => Evaluation::query()->count(),
            'pending' => Evaluation::query()->where('status', EvaluationStatus::Pending)->count(),
            'in_progress' => Evaluation::query()->where('status', EvaluationStatus::InProgress)->count(),
            'completed' => Evaluation::query()->where('status', EvaluationStatus::Completed)->count(),
        ];
    }

    #[Computed]
    public function recentEvaluations()
    {
        return Evaluation::query()
            ->with(['company', 'worker', 'jobPosition', 'group'])
            ->withCount('items')
            ->orderByDesc('created_at')
            ->limit(6)
            ->get();
    }

    #[Computed]
    public function companyStats()
    {
        return Company::query()
            ->withCount([
                'workers',
                'evaluations',
                'evaluations as completed_evaluations_count' => fn ($query) => $query->where('status', EvaluationStatus::Completed),
            ])
            ->orderByDesc('evaluations_count')
            ->limit(5)
            ->get();
    }
}; ?>

<div class="flex flex-col gap-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <flux:heading size="xl">Panel de control</flux:heading>
                <flux:subheading>Resumen de empresas, trabajadores y evaluaciones psicológicas.</flux:subheading>
            </div>

            <flux:button variant="primary" icon="plus" :href="route('evaluations.create')" wire:navigate>
                Generar evaluación
            </flux:button>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <div class="flex items-center justify-between">
                    <flux:text class="text-xs font-medium uppercase tracking-wide">Empresas activas</flux:text>
                    <flux:icon.building-office class="size-5 text-zinc-400" />
                </div>
                <div class="mt-2 text-3xl font-semibold">{{ $this->stats['companies'] }}</div>
                <flux:link :href="route('companies.index')" wire:navigate class="mt-1 text-xs">Gestionar empresas</flux:link>
            </div>

            <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <div class="flex items-center justify-between">
                    <flux:text class="text-xs font-medium uppercase tracking-wide">Trabajadores</flux:text>
                    <flux:icon.users class="size-5 text-zinc-400" />
                </div>
                <div class="mt-2 text-3xl font-semibold">{{ $this->stats['workers'] }}</div>
                <flux:text class="mt-1 text-xs">Personal activo registrado</flux:text>
            </div>

            <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <div class="flex items-center justify-between">
                    <flux:text class="text-xs font-medium uppercase tracking-wide">Por completar</flux:text>
                    <flux:icon.clock class="size-5 text-amber-500" />
                </div>
                <div class="mt-2 text-3xl font-semibold text-amber-600 dark:text-amber-400">
                    {{ $this->stats['pending'] + $this->stats['in_progress'] }}
                </div>
                <flux:text class="mt-1 text-xs">
                    {{ $this->stats['pending'] }} pendientes · {{ $this->stats['in_progress'] }} en proceso
                </flux:text>
            </div>

            <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <div class="flex items-center justify-between">
                    <flux:text class="text-xs font-medium uppercase tracking-wide">Completadas</flux:text>
                    <flux:icon.check-circle class="size-5 text-emerald-500" />
                </div>
                <div class="mt-2 text-3xl font-semibold text-emerald-600 dark:text-emerald-400">{{ $this->stats['completed'] }}</div>
                <flux:text class="mt-1 text-xs">{{ $this->stats['evaluations'] }} evaluaciones en total</flux:text>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <flux:link :href="route('evaluation-groups.index')" wire:navigate class="group rounded-xl border border-zinc-200 p-4 transition hover:border-zinc-300 hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800/50">
                <div class="flex items-center gap-3">
                    <div class="rounded-lg bg-blue-50 p-2 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">
                        <flux:icon.squares-2x2 class="size-5" />
                    </div>
                    <div>
                        <div class="font-medium">Agrupaciones</div>
                        <flux:text class="text-xs">{{ $this->stats['groups'] }} baterías configuradas</flux:text>
                    </div>
                </div>
            </flux:link>

            <flux:link :href="route('evaluation-types.index')" wire:navigate class="group rounded-xl border border-zinc-200 p-4 transition hover:border-zinc-300 hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800/50">
                <div class="flex items-center gap-3">
                    <div class="rounded-lg bg-violet-50 p-2 text-violet-600 dark:bg-violet-900/30 dark:text-violet-400">
                        <flux:icon.clipboard-document-list class="size-5" />
                    </div>
                    <div>
                        <div class="font-medium">Tipos de evaluación</div>
                        <flux:text class="text-xs">{{ $this->stats['types'] }} pruebas disponibles</flux:text>
                    </div>
                </div>
            </flux:link>

            <flux:link :href="route('evaluations.index')" wire:navigate class="group rounded-xl border border-zinc-200 p-4 transition hover:border-zinc-300 hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800/50">
                <div class="flex items-center gap-3">
                    <div class="rounded-lg bg-emerald-50 p-2 text-emerald-600 dark:bg-emerald-900/30 dark:text-emerald-400">
                        <flux:icon.clipboard-document-check class="size-5" />
                    </div>
                    <div>
                        <div class="font-medium">Evaluaciones</div>
                        <flux:text class="text-xs">Historial y resultados</flux:text>
                    </div>
                </div>
            </flux:link>
        </div>

        <div class="grid gap-6 xl:grid-cols-3">
            <div class="overflow-x-auto rounded-xl border border-zinc-200 xl:col-span-2 dark:border-zinc-700">
                <div class="flex items-center justify-between border-b border-zinc-200 p-5 dark:border-zinc-700">
                    <div>
                        <flux:heading size="lg">Evaluaciones recientes</flux:heading>
                        <flux:subheading>Últimas evaluaciones generadas en la plataforma.</flux:subheading>
                    </div>
                    <flux:button size="sm" variant="ghost" :href="route('evaluations.index')" wire:navigate>Ver todas</flux:button>
                </div>

                @if ($this->recentEvaluations->isEmpty())
                    <div class="p-10 text-center">
                        <flux:text>Aún no se han generado evaluaciones.</flux:text>
                        <div class="mt-3">
                            <flux:button size="sm" variant="primary" :href="route('evaluations.create')" wire:navigate>Generar la primera</flux:button>
                        </div>
                    </div>
                @else
                    <flux:table>
                        <flux:table.columns>
                            <flux:table.column>Código</flux:table.column>
                            <flux:table.column>Trabajador</flux:table.column>
                            <flux:table.column>Empresa</flux:table.column>
                            <flux:table.column>Estado</flux:table.column>
                        </flux:table.columns>
                        <flux:table.rows>
                            @foreach ($this->recentEvaluations as $evaluation)
                                <flux:table.row :key="$evaluation->id">
                                    <flux:table.cell>
                                        <flux:link :href="route('evaluations.show', $evaluation)" wire:navigate class="font-mono text-xs font-semibold">
                                            {{ $evaluation->code }}
                                        </flux:link>
                                    </flux:table.cell>
                                    <flux:table.cell>
                                        <div class="flex flex-col">
                                            <span class="font-medium">{{ $evaluation->worker?->fullName() }}</span>
                                            <flux:text class="text-xs">{{ $evaluation->jobPosition?->name ?? 'Sin cargo' }}</flux:text>
                                        </div>
                                    </flux:table.cell>
                                    <flux:table.cell>{{ $evaluation->company?->name }}</flux:table.cell>
                                    <flux:table.cell>
                                        <flux:badge size="sm" :color="$evaluation->status->color()">
                                            {{ $evaluation->status->label() }}
                                        </flux:badge>
                                    </flux:table.cell>
                                </flux:table.row>
                            @endforeach
                        </flux:table.rows>
                    </flux:table>
                @endif
            </div>

            <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <flux:heading size="lg">Empresas</flux:heading>
                <flux:subheading>Actividad por organización.</flux:subheading>

                <div class="mt-5 space-y-4">
                    @php($maxEvaluations = max(1, $this->companyStats->max('evaluations_count')))
                    @forelse ($this->companyStats as $company)
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <flux:link :href="route('companies.show', $company)" wire:navigate class="truncate text-sm font-medium">
                                    {{ $company->name }}
                                </flux:link>
                                <flux:text class="shrink-0 text-xs">{{ $company->evaluations_count }}</flux:text>
                            </div>
                            <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                                <div class="h-full rounded-full bg-blue-600" style="width: {{ round($company->evaluations_count / $maxEvaluations * 100) }}%"></div>
                            </div>
                            <flux:text class="mt-1 text-xs">
                                {{ $company->workers_count }} trabajadores · {{ $company->completed_evaluations_count }} completadas
                            </flux:text>
                        </div>
                    @empty
                        <flux:text>No hay empresas registradas.</flux:text>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
