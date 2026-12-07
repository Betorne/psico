<?php

use App\Models\EvaluationGroup;
use App\Models\EvaluationType;
use App\Models\JobPosition;
use Flux\Flux;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Agrupaciones de evaluación')] class extends Component {
    public string $search = '';

    public ?int $editingId = null;

    public array $form = [
        'name' => '',
        'description' => '',
        'types' => [],
        'job_positions' => [],
        'is_active' => true,
    ];

    public function openCreate(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->form = [
            'name' => '',
            'description' => '',
            'types' => [],
            'job_positions' => [],
            'is_active' => true,
        ];

        Flux::modal('group-modal')->show();
    }

    public function openEdit(int $groupId): void
    {
        $group = EvaluationGroup::query()
            ->with(['types', 'jobPositions'])
            ->findOrFail($groupId);

        $this->resetValidation();
        $this->editingId = $group->id;
        $this->form = [
            'name' => $group->name,
            'description' => $group->description ?? '',
            'types' => $group->types->pluck('id')->map(fn ($id) => (string) $id)->all(),
            'job_positions' => $group->jobPositions->pluck('id')->map(fn ($id) => (string) $id)->all(),
            'is_active' => $group->is_active,
        ];

        Flux::modal('group-modal')->show();
    }

    public function save(): void
    {
        $validated = $this->validate([
            'form.name' => ['required', 'string', 'max:255', Rule::unique('evaluation_groups', 'name')->ignore($this->editingId)],
            'form.description' => ['nullable', 'string', 'max:2000'],
            'form.types' => ['array'],
            'form.types.*' => ['exists:evaluation_types,id'],
            'form.job_positions' => ['array'],
            'form.job_positions.*' => ['exists:job_positions,id'],
            'form.is_active' => ['boolean'],
        ]);

        $data = [
            'name' => $validated['form']['name'],
            'description' => $validated['form']['description'] ?? null,
            'is_active' => $validated['form']['is_active'],
        ];

        $typeIds = collect($this->form['types'])->map(fn ($id) => (int) $id)->all();
        $positionIds = collect($this->form['job_positions'])->map(fn ($id) => (int) $id)->all();

        if ($this->editingId) {
            $group = EvaluationGroup::query()->findOrFail($this->editingId);
            $group->update($data);
            $message = 'Agrupación actualizada correctamente.';
        } else {
            $group = EvaluationGroup::create($data);
            $message = 'Agrupación creada correctamente.';
        }

        $group->types()->sync($typeIds);
        $group->jobPositions()->sync($positionIds);

        $this->editingId = null;
        unset($this->groups);

        Flux::modal('group-modal')->close();
        Flux::toast(variant: 'success', text: $message);
    }

    public function delete(int $groupId): void
    {
        EvaluationGroup::query()->findOrFail($groupId)->delete();

        unset($this->groups);

        Flux::toast(variant: 'success', text: 'Agrupación eliminada. Las evaluaciones generadas se conservan sin batería.');
    }

    #[Computed]
    public function groups()
    {
        $term = '%'.trim($this->search).'%';

        return EvaluationGroup::query()
            ->with([
                'types' => fn ($query) => $query->orderBy('category')->orderBy('name'),
                'jobPositions.company',
            ])
            ->withCount('evaluations')
            ->when(trim($this->search) !== '', function ($query) use ($term) {
                $query->where(function ($query) use ($term) {
                    $query->where('name', 'like', $term)
                        ->orWhere('description', 'like', $term);
                });
            })
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function availableTypes()
    {
        return EvaluationType::query()
            ->orderBy('category')
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function jobPositions()
    {
        return JobPosition::query()
            ->with('company')
            ->leftJoin('companies', 'companies.id', '=', 'job_positions.company_id')
            ->orderBy('companies.name')
            ->orderBy('job_positions.name')
            ->select('job_positions.*')
            ->get();
    }
}; ?>

<div class="flex flex-col gap-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <flux:heading size="xl">Agrupaciones de evaluación</flux:heading>
                <flux:subheading>Baterías de pruebas que se asignan a los cargos; las agrupaciones pueden usarse en distintas empresas.</flux:subheading>
            </div>

            <flux:button variant="primary" icon="plus" wire:click="openCreate">
                Nueva agrupación
            </flux:button>
        </div>

        <div class="max-w-sm">
            <flux:input
                wire:model.live.debounce.300ms="search"
                icon="magnifying-glass"
                placeholder="Buscar agrupación..."
                clearable
            />
        </div>

        @if ($this->groups->isEmpty())
            <div class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-zinc-300 py-16 text-center dark:border-zinc-700">
                <flux:icon.squares-2x2 class="size-10 text-zinc-400" />
                <flux:heading>No hay agrupaciones</flux:heading>
                <flux:text>Crea una batería con los tipos de evaluación y asígnala a uno o más cargos.</flux:text>
                <flux:button variant="primary" icon="plus" wire:click="openCreate">Crear agrupación</flux:button>
            </div>
        @else
            <div class="grid gap-4 lg:grid-cols-2">
                @foreach ($this->groups as $group)
                    <div class="flex flex-col gap-4 rounded-xl border border-zinc-200 p-5 dark:border-zinc-700" wire:key="group-{{ $group->id }}">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <flux:heading size="lg">{{ $group->name }}</flux:heading>
                                    <flux:badge size="sm" :color="$group->is_active ? 'green' : 'zinc'">
                                        {{ $group->is_active ? 'Activa' : 'Inactiva' }}
                                    </flux:badge>
                                </div>
                                <flux:text class="mt-1 text-sm">{{ $group->description ?: 'Sin descripción' }}</flux:text>
                            </div>
                            <div class="flex shrink-0 gap-1">
                                <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="openEdit({{ $group->id }})" />
                                <flux:button
                                    size="sm"
                                    variant="ghost"
                                    icon="trash"
                                    wire:click="delete({{ $group->id }})"
                                    wire:confirm="¿Eliminar la agrupación {{ $group->name }}?"
                                />
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-zinc-500 dark:text-zinc-400">
                            <span class="inline-flex items-center gap-1.5">
                                <flux:icon.clipboard-document-list class="size-4" />
                                {{ $group->types->count() }} pruebas
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <flux:icon.clock class="size-4" />
                                {{ $group->totalMinutes() }} min
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <flux:icon.clipboard-document-check class="size-4" />
                                {{ $group->evaluations_count }} evaluaciones
                            </span>
                        </div>

                        <div>
                            <flux:text class="mb-2 text-xs font-medium uppercase tracking-wide">Tipos incluidos</flux:text>
                            <div class="flex flex-wrap gap-1.5">
                                @forelse ($group->types as $type)
                                    <flux:badge size="sm" color="zinc">{{ $type->code }} · {{ $type->name }}</flux:badge>
                                @empty
                                    <flux:text class="text-xs">Aún no se han agregado pruebas.</flux:text>
                                @endforelse
                            </div>
                        </div>

                        <div>
                            <flux:text class="mb-2 text-xs font-medium uppercase tracking-wide">Cargos asignados</flux:text>
                            <div class="flex flex-wrap gap-1.5">
                                @forelse ($group->jobPositions as $position)
                                    <flux:badge size="sm" color="blue">
                                        {{ $position->company?->name }} · {{ $position->name }}
                                    </flux:badge>
                                @empty
                                    <flux:badge size="sm" color="amber">Sin cargos asignados</flux:badge>
                                @endforelse
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

    <flux:modal name="group-modal" class="md:w-[48rem]">
        <form wire:submit="save" class="w-full space-y-6">
            <div>
                <flux:heading size="lg">{{ $editingId ? 'Editar agrupación' : 'Nueva agrupación' }}</flux:heading>
                <flux:subheading>Combina tipos de evaluación y asígnalos a los cargos correspondientes.</flux:subheading>
            </div>

            <flux:input wire:model="form.name" label="Nombre de la agrupación" placeholder="Ej. Batería Operativa" required />
            <flux:textarea wire:model="form.description" label="Descripción" rows="2" />

            <div class="max-h-[52vh] space-y-5 overflow-y-auto pe-2">
                <div>
                    <flux:heading size="sm">Tipos de evaluación</flux:heading>
                    <flux:subheading class="mb-3">Selecciona las pruebas que formarán parte de esta batería.</flux:subheading>

                    <flux:checkbox.group wire:model="form.types">
                        <div class="space-y-4">
                            @foreach ($this->availableTypes->groupBy('category') as $categoryName => $types)
                                <div>
                                    <flux:text class="mb-2 text-xs font-semibold uppercase tracking-wide text-zinc-500">{{ $categoryName }}</flux:text>
                                    <div class="grid gap-2 sm:grid-cols-2">
                                        @foreach ($types as $type)
                                            <flux:checkbox value="{{ $type->id }}" label="{{ $type->code }} · {{ $type->name }}" />
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </flux:checkbox.group>
                </div>

                <flux:separator />

                <div>
                    <flux:heading size="sm">Cargos asignados</flux:heading>
                    <flux:subheading class="mb-3">La agrupación se ofrecerá al generar evaluaciones para estos cargos.</flux:subheading>

                    <flux:checkbox.group wire:model="form.job_positions">
                        <div class="space-y-4">
                            @foreach ($this->jobPositions->groupBy(fn ($position) => $position->company?->name ?? 'Sin empresa') as $companyName => $positions)
                                <div>
                                    <flux:text class="mb-2 text-xs font-semibold uppercase tracking-wide text-zinc-500">{{ $companyName }}</flux:text>
                                    <div class="grid gap-2 sm:grid-cols-2">
                                        @foreach ($positions as $position)
                                            <flux:checkbox value="{{ $position->id }}" label="{{ $position->name }}" />
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </flux:checkbox.group>
                </div>
            </div>

            <flux:switch wire:model="form.is_active" label="Agrupación activa" />

            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Cancelar</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Guardar</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
