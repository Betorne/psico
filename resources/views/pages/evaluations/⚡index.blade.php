<?php

use App\Enums\EvaluationStatus;
use App\Models\Company;
use App\Models\Evaluation;
use Flux\Flux;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Evaluaciones')] class extends Component {
    use WithPagination;

    public string $search = '';

    public string $companyFilter = '';

    public string $statusFilter = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'companyFilter', 'statusFilter'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->companyFilter = '';
        $this->statusFilter = '';
        $this->resetPage();
    }

    public function delete(int $evaluationId): void
    {
        Evaluation::query()->findOrFail($evaluationId)->delete();

        unset($this->evaluations, $this->stats);

        Flux::toast(variant: 'success', text: 'Evaluación eliminada.');
    }

    #[Computed]
    public function evaluations()
    {
        $term = '%'.trim($this->search).'%';

        return Evaluation::query()
            ->with(['company', 'worker', 'jobPosition', 'group'])
            ->withCount('items')
            ->when(trim($this->search) !== '', function ($query) use ($term) {
                $query->where(function ($query) use ($term) {
                    $query->where('code', 'like', $term)
                        ->orWhereHas('worker', function ($query) use ($term) {
                            $query->where('first_name', 'like', $term)
                                ->orWhere('last_name', 'like', $term)
                                ->orWhere('document_number', 'like', $term);
                        });
                });
            })
            ->when($this->companyFilter !== '', fn ($query) => $query->where('company_id', $this->companyFilter))
            ->when($this->statusFilter !== '', fn ($query) => $query->where('status', $this->statusFilter))
            ->orderByDesc('created_at')
            ->paginate(10);
    }

    #[Computed]
    public function companies()
    {
        return Company::query()->orderBy('name')->get();
    }

    #[Computed]
    public function stats(): array
    {
        $counts = Evaluation::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'total' => (int) $counts->sum(),
            'pending' => (int) ($counts[EvaluationStatus::Pending->value] ?? 0),
            'in_progress' => (int) ($counts[EvaluationStatus::InProgress->value] ?? 0),
            'completed' => (int) ($counts[EvaluationStatus::Completed->value] ?? 0),
        ];
    }
}; ?>

<div class="flex flex-col gap-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <flux:heading size="xl">Evaluaciones psicológicas</flux:heading>
                <flux:subheading>Evaluaciones generadas a partir de la batería asignada al cargo.</flux:subheading>
            </div>

            <flux:button variant="primary" icon="plus" :href="route('evaluations.create')" wire:navigate>
                Nueva evaluación
            </flux:button>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <flux:text class="text-xs uppercase tracking-wide">Total</flux:text>
                <div class="mt-1 text-2xl font-semibold">{{ $this->stats['total'] }}</div>
            </div>
            <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <flux:text class="text-xs uppercase tracking-wide">Pendientes</flux:text>
                <div class="mt-1 text-2xl font-semibold text-amber-600 dark:text-amber-400">{{ $this->stats['pending'] }}</div>
            </div>
            <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <flux:text class="text-xs uppercase tracking-wide">En proceso</flux:text>
                <div class="mt-1 text-2xl font-semibold text-blue-600 dark:text-blue-400">{{ $this->stats['in_progress'] }}</div>
            </div>
            <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <flux:text class="text-xs uppercase tracking-wide">Completadas</flux:text>
                <div class="mt-1 text-2xl font-semibold text-emerald-600 dark:text-emerald-400">{{ $this->stats['completed'] }}</div>
            </div>
        </div>

        <div class="flex flex-col gap-3 lg:flex-row">
            <div class="w-full max-w-sm">
                <flux:input
                    wire:model.live.debounce.300ms="search"
                    icon="magnifying-glass"
                    placeholder="Buscar por código o trabajador..."
                    clearable
                />
            </div>
            <div class="w-full lg:w-64">
                <flux:select wire:model.live="companyFilter">
                    <option value="">Todas las empresas</option>
                    @foreach ($this->companies as $company)
                        <option value="{{ $company->id }}">{{ $company->name }}</option>
                    @endforeach
                </flux:select>
            </div>
            <div class="w-full lg:w-48">
                <flux:select wire:model.live="statusFilter">
                    <option value="">Todos los estados</option>
                    @foreach (EvaluationStatus::options() as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </flux:select>
            </div>
            @if ($search !== '' || $companyFilter !== '' || $statusFilter !== '')
                <flux:button variant="ghost" icon="x-mark" wire:click="clearFilters">Limpiar</flux:button>
            @endif
        </div>

        @if ($this->evaluations->isEmpty())
            <div class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-zinc-300 py-16 text-center dark:border-zinc-700">
                <flux:icon.clipboard-document-check class="size-10 text-zinc-400" />
                <flux:heading>No se encontraron evaluaciones</flux:heading>
                <flux:text>Genera una evaluación eligiendo empresa, trabajador y cargo.</flux:text>
                <flux:button variant="primary" icon="plus" :href="route('evaluations.create')" wire:navigate>Nueva evaluación</flux:button>
            </div>
        @else
            <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
                <flux:table>
                    <flux:table.columns>
                        <flux:table.column>Código</flux:table.column>
                        <flux:table.column>Trabajador</flux:table.column>
                        <flux:table.column>Empresa / Cargo</flux:table.column>
                        <flux:table.column>Agrupación</flux:table.column>
                        <flux:table.column>Pruebas</flux:table.column>
                        <flux:table.column>Estado</flux:table.column>
                        <flux:table.column>Fecha</flux:table.column>
                        <flux:table.column></flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @foreach ($this->evaluations as $evaluation)
                            <flux:table.row :key="$evaluation->id">
                                <flux:table.cell>
                                    <flux:link :href="route('evaluations.show', $evaluation)" wire:navigate class="font-mono text-xs font-semibold">
                                        {{ $evaluation->code }}
                                    </flux:link>
                                </flux:table.cell>
                                <flux:table.cell>
                                    <div class="flex flex-col">
                                        <span class="font-medium">{{ $evaluation->worker?->fullName() ?? 'Trabajador eliminado' }}</span>
                                        <flux:text class="text-xs">{{ $evaluation->worker?->document_number }}</flux:text>
                                    </div>
                                </flux:table.cell>
                                <flux:table.cell>
                                    <div class="flex flex-col">
                                        <span class="text-sm">{{ $evaluation->company?->name }}</span>
                                        <flux:text class="text-xs">{{ $evaluation->jobPosition?->name ?? 'Sin cargo' }}</flux:text>
                                    </div>
                                </flux:table.cell>
                                <flux:table.cell>{{ $evaluation->group?->name ?? 'Sin agrupación' }}</flux:table.cell>
                                <flux:table.cell>{{ $evaluation->items_count }}</flux:table.cell>
                                <flux:table.cell>
                                    <flux:badge size="sm" :color="$evaluation->status->color()">
                                        {{ $evaluation->status->label() }}
                                    </flux:badge>
                                </flux:table.cell>
                                <flux:table.cell>
                                    <div class="flex flex-col">
                                        <span class="text-sm">{{ $evaluation->scheduled_for?->format('d/m/Y') ?? '—' }}</span>
                                        <flux:text class="text-xs">Creada {{ $evaluation->created_at->format('d/m/Y') }}</flux:text>
                                    </div>
                                </flux:table.cell>
                                <flux:table.cell class="text-end">
                                    <div class="flex justify-end gap-1">
                                        <flux:button size="sm" variant="ghost" icon="eye" :href="route('evaluations.show', $evaluation)" wire:navigate />
                                        <flux:button
                                            size="sm"
                                            variant="ghost"
                                            icon="trash"
                                            wire:click="delete({{ $evaluation->id }})"
                                            wire:confirm="¿Eliminar la evaluación {{ $evaluation->code }}?"
                                        />
                                    </div>
                                </flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>
            </div>

            <div>
                {{ $this->evaluations->links() }}
            </div>
        @endif
    </div>
</div>
