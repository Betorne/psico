<?php

use App\Models\Company;
use App\Models\JobPosition;
use App\Models\Worker;
use Flux\Flux;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Detalle de empresa')] class extends Component {
    public int $companyId;

    public string $workerSearch = '';

    public ?int $editingCargoId = null;

    public ?int $editingWorkerId = null;

    public bool $showNewCargo = false;

    public string $newCargoName = '';

    public array $cargoForm = [
        'name' => '',
        'description' => '',
        'is_active' => true,
        'shared' => false,
    ];

    public array $workerForm = [
        'first_name' => '',
        'last_name' => '',
        'document_type' => 'DNI',
        'document_number' => '',
        'email' => '',
        'phone' => '',
        'birth_date' => '',
        'gender' => '',
        'job_position_id' => '',
        'is_active' => true,
    ];

    public function mount(Company $company): void
    {
        $this->companyId = $company->id;
    }

    #[Computed]
    public function company(): Company
    {
        return Company::query()
            ->withCount(['workers', 'jobPositions', 'evaluations'])
            ->with([
                'jobPositions' => fn ($query) => $query
                    ->withCount('workers')
                    ->with('evaluationGroups')
                    ->orderBy('name'),
            ])
            ->findOrFail($this->companyId);
    }

    #[Computed]
    public function workers()
    {
        $term = '%'.trim($this->workerSearch).'%';

        return Worker::query()
            ->where('company_id', $this->companyId)
            ->with('jobPosition')
            ->when(trim($this->workerSearch) !== '', function ($query) use ($term) {
                $query->where(function ($query) use ($term) {
                    $query->where('first_name', 'like', $term)
                        ->orWhere('last_name', 'like', $term)
                        ->orWhere('document_number', 'like', $term)
                        ->orWhere('email', 'like', $term);
                });
            })
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();
    }

    public function openCreateCargo(): void
    {
        $this->resetValidation();
        $this->editingCargoId = null;
        $this->cargoForm = ['name' => '', 'description' => '', 'is_active' => true, 'shared' => false];

        Flux::modal('cargo-modal')->show();
    }

    public function openEditCargo(int $cargoId): void
    {
        $cargo = JobPosition::query()
            ->where(fn ($query) => $query->whereNull('company_id')->orWhere('company_id', $this->companyId))
            ->findOrFail($cargoId);

        $this->resetValidation();
        $this->editingCargoId = $cargo->id;
        $this->cargoForm = [
            'name' => $cargo->name,
            'description' => $cargo->description ?? '',
            'is_active' => $cargo->is_active,
            'shared' => $cargo->company_id === null,
        ];

        Flux::modal('cargo-modal')->show();
    }

    public function saveCargo(): void
    {
        $shared = (bool) ($this->cargoForm['shared'] ?? false);

        $uniqueName = Rule::unique('job_positions', 'name')
            ->ignore($this->editingCargoId);

        if ($shared) {
            $uniqueName->whereNull('company_id');
        } else {
            $uniqueName->where('company_id', $this->companyId);
        }

        $validated = $this->validate([
            'cargoForm.name' => [
                'required',
                'string',
                'max:255',
                $uniqueName,
            ],
            'cargoForm.description' => ['nullable', 'string', 'max:1000'],
            'cargoForm.is_active' => ['boolean'],
            'cargoForm.shared' => ['nullable', 'boolean'],
        ]);

        $data = collect($validated['cargoForm'])->except('shared')->all();
        $companyId = $shared ? null : $this->companyId;

        if ($this->editingCargoId) {
            JobPosition::query()
                ->where(fn ($query) => $query->whereNull('company_id')->orWhere('company_id', $this->companyId))
                ->findOrFail($this->editingCargoId)
                ->update($data + ['company_id' => $companyId]);
            $message = 'Cargo actualizado correctamente.';
        } else {
            JobPosition::create($data + ['company_id' => $companyId]);
            $message = 'Cargo registrado correctamente.';
        }

        $this->editingCargoId = null;
        unset($this->company, $this->workers);

        Flux::modal('cargo-modal')->close();
        Flux::toast(variant: 'success', text: $message);
    }

    public function deleteCargo(int $cargoId): void
    {
        JobPosition::query()
            ->where(fn ($query) => $query->whereNull('company_id')->orWhere('company_id', $this->companyId))
            ->findOrFail($cargoId)
            ->delete();

        unset($this->company, $this->workers);

        Flux::toast(variant: 'success', text: 'Cargo eliminado. Los trabajadores quedaron sin cargo asignado.');
    }

    public function openCreateWorker(): void
    {
        $this->resetValidation();
        $this->editingWorkerId = null;
        $this->showNewCargo = $this->company->availableJobPositions()->isEmpty();
        $this->newCargoName = '';
        $this->workerForm = [
            'first_name' => '',
            'last_name' => '',
            'document_type' => 'DNI',
            'document_number' => '',
            'email' => '',
            'phone' => '',
            'birth_date' => '',
            'gender' => '',
            'job_position_id' => '',
            'is_active' => true,
        ];

        Flux::modal('worker-modal')->show();
    }

    public function openEditWorker(int $workerId): void
    {
        $worker = Worker::query()
            ->where('company_id', $this->companyId)
            ->findOrFail($workerId);

        $this->resetValidation();
        $this->editingWorkerId = $worker->id;
        $this->showNewCargo = false;
        $this->newCargoName = '';
        $this->workerForm = [
            'first_name' => $worker->first_name,
            'last_name' => $worker->last_name,
            'document_type' => $worker->document_type,
            'document_number' => $worker->document_number,
            'email' => $worker->email ?? '',
            'phone' => $worker->phone ?? '',
            'birth_date' => $worker->birth_date?->format('Y-m-d') ?? '',
            'gender' => $worker->gender ?? '',
            'job_position_id' => $worker->job_position_id ?? '',
            'is_active' => $worker->is_active,
        ];

        Flux::modal('worker-modal')->show();
    }

    public function toggleNewCargo(): void
    {
        $this->resetValidation('newCargoName');
        $this->showNewCargo = ! $this->showNewCargo;
    }

    public function createCargoFromWorker(): void
    {
        $validated = $this->validate([
            'newCargoName' => [
                'required',
                'string',
                'max:255',
                Rule::unique('job_positions', 'name')->where('company_id', $this->companyId),
            ],
        ]);

        $cargo = JobPosition::create([
            'company_id' => $this->companyId,
            'name' => $validated['newCargoName'],
            'is_active' => true,
        ]);

        $this->workerForm['job_position_id'] = (string) $cargo->id;
        $this->newCargoName = '';
        $this->showNewCargo = false;

        unset($this->company, $this->workers);

        Flux::toast(variant: 'success', text: 'Cargo creado y asignado al trabajador.');
    }

    public function saveWorker(): void
    {
        $validated = $this->validate([
            'workerForm.first_name' => ['required', 'string', 'max:120'],
            'workerForm.last_name' => ['required', 'string', 'max:120'],
            'workerForm.document_type' => ['required', 'string', 'max:20'],
            'workerForm.document_number' => [
                'required',
                'string',
                'max:30',
                Rule::unique('workers', 'document_number')
                    ->where('company_id', $this->companyId)
                    ->ignore($this->editingWorkerId),
            ],
            'workerForm.email' => ['nullable', 'email', 'max:255'],
            'workerForm.phone' => ['nullable', 'string', 'max:30'],
            'workerForm.birth_date' => ['nullable', 'date', 'before:today'],
            'workerForm.gender' => ['nullable', 'string', 'max:20'],
            'workerForm.job_position_id' => [
                'nullable',
                Rule::exists('job_positions', 'id'),
            ],
            'workerForm.is_active' => ['boolean'],
        ]);

        $data = $validated['workerForm'];
        $data['job_position_id'] = filled($data['job_position_id'] ?? null) ? $data['job_position_id'] : null;
        $data['email'] = filled($data['email'] ?? null) ? $data['email'] : null;
        $data['phone'] = filled($data['phone'] ?? null) ? $data['phone'] : null;
        $data['birth_date'] = filled($data['birth_date'] ?? null) ? $data['birth_date'] : null;
        $data['gender'] = filled($data['gender'] ?? null) ? $data['gender'] : null;

        if ($this->editingWorkerId) {
            Worker::query()
                ->where('company_id', $this->companyId)
                ->findOrFail($this->editingWorkerId)
                ->update($data);
            $message = 'Trabajador actualizado correctamente.';
        } else {
            Worker::create($data + ['company_id' => $this->companyId]);
            $message = 'Trabajador registrado correctamente.';
        }

        $this->editingWorkerId = null;
        unset($this->company, $this->workers);

        Flux::modal('worker-modal')->close();
        Flux::toast(variant: 'success', text: $message);
    }

    public function deleteWorker(int $workerId): void
    {
        Worker::query()
            ->where('company_id', $this->companyId)
            ->findOrFail($workerId)
            ->delete();

        unset($this->company, $this->workers);

        Flux::toast(variant: 'success', text: 'Trabajador eliminado.');
    }
}; ?>

<div class="flex flex-col gap-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="flex flex-col gap-2">
                <flux:button variant="ghost" size="sm" icon="arrow-left" :href="route('companies.index')" wire:navigate class="-ms-2 w-fit">
                    Empresas
                </flux:button>
                <div class="flex flex-wrap items-center gap-3">
                    <flux:heading size="xl">{{ $this->company->name }}</flux:heading>
                    <flux:badge size="sm" :color="$this->company->is_active ? 'green' : 'zinc'">
                        {{ $this->company->is_active ? 'Activa' : 'Inactiva' }}
                    </flux:badge>
                </div>
                <flux:text>
                    {{ $this->company->tax_id ?: 'Sin RUT' }}
                    @if ($this->company->address)
                        · {{ $this->company->address }}
                    @endif
                </flux:text>
            </div>

            <flux:button variant="primary" icon="plus" :href="route('evaluations.create', ['company' => $this->company->id])" wire:navigate>
                Generar evaluación
            </flux:button>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <flux:text class="text-xs uppercase tracking-wide">Trabajadores</flux:text>
                <div class="mt-1 text-2xl font-semibold">{{ $this->company->workers_count }}</div>
            </div>
            <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <flux:text class="text-xs uppercase tracking-wide">Cargos</flux:text>
                <div class="mt-1 text-2xl font-semibold">{{ $this->company->job_positions_count }}</div>
            </div>
            <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <flux:text class="text-xs uppercase tracking-wide">Evaluaciones</flux:text>
                <div class="mt-1 text-2xl font-semibold">{{ $this->company->evaluations_count }}</div>
            </div>
            <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <flux:text class="text-xs uppercase tracking-wide">Contacto</flux:text>
                <div class="mt-1 truncate text-sm font-medium">{{ $this->company->email ?: 'Sin correo' }}</div>
                <flux:text class="truncate text-xs">{{ $this->company->phone ?: 'Sin teléfono' }}</flux:text>
            </div>
        </div>

        <div class="grid gap-6 xl:grid-cols-2">
            <section class="rounded-xl border border-zinc-200 dark:border-zinc-700">
                <div class="flex items-center justify-between gap-3 border-b border-zinc-200 p-5 dark:border-zinc-700">
                    <div>
                        <flux:heading size="lg">Cargos</flux:heading>
                        <flux:subheading>Puestos de trabajo de la empresa.</flux:subheading>
                    </div>
                    <flux:button size="sm" icon="plus" wire:click="openCreateCargo">Agregar</flux:button>
                </div>

                @if ($this->company->jobPositions->isEmpty())
                    <div class="p-8 text-center">
                        <flux:text>Cargos solo exclusivos de la empresa, si se seleccionan como global se desaparecen de esta sección</flux:text>
                    </div>
                @else
                    <div class="divide-y divide-zinc-200 dark:divide-zinc-700">
                        @foreach ($this->company->jobPositions as $cargo)
                            <div class="flex items-start justify-between gap-3 p-4" wire:key="cargo-{{ $cargo->id }}">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <flux:text class="font-medium">{{ $cargo->name }}</flux:text>
                                        <flux:badge size="sm" color="zinc">{{ $cargo->workers_count }} trabajador(es)</flux:badge>
                                    </div>
                                    <flux:text class="mt-1 text-xs">{{ $cargo->description ?: 'Sin descripción' }}</flux:text>
                                    <div class="mt-2 flex flex-wrap gap-1">
                                        @forelse ($cargo->evaluationGroups as $group)
                                            <flux:badge size="sm" color="blue">{{ $group->name }}</flux:badge>
                                        @empty
                                            <flux:badge size="sm" color="amber">Sin batería asignada</flux:badge>
                                        @endforelse
                                    </div>
                                </div>
                                <div class="flex shrink-0 gap-1">
                                    <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="openEditCargo({{ $cargo->id }})" />
                                    <flux:button
                                        size="sm"
                                        variant="ghost"
                                        icon="trash"
                                        wire:click="deleteCargo({{ $cargo->id }})"
                                        wire:confirm="¿Eliminar el cargo {{ $cargo->name }}?"
                                    />
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="rounded-xl border border-zinc-200 dark:border-zinc-700">
                <div class="flex items-center justify-between gap-3 border-b border-zinc-200 p-5 dark:border-zinc-700">
                    <div>
                        <flux:heading size="lg">Trabajadores</flux:heading>
                        <flux:subheading>Personal registrado en la empresa.</flux:subheading>
                    </div>
                    <flux:button size="sm" icon="plus" wire:click="openCreateWorker">Agregar</flux:button>
                </div>

                <div class="border-b border-zinc-200 p-4 dark:border-zinc-700">
                    <flux:input
                        wire:model.live.debounce.300ms="workerSearch"
                        icon="magnifying-glass"
                        placeholder="Buscar trabajador..."
                        size="sm"
                        clearable
                    />
                </div>

                @if ($this->workers->isEmpty())
                    <div class="p-8 text-center">
                        <flux:text>No se encontraron trabajadores.</flux:text>
                    </div>
                @else
                    <div class="max-h-[32rem] divide-y divide-zinc-200 overflow-y-auto dark:divide-zinc-700">
                        @foreach ($this->workers as $worker)
                            <div class="flex items-start justify-between gap-3 p-4" wire:key="worker-{{ $worker->id }}">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <flux:text class="font-medium">{{ $worker->fullName() }}</flux:text>
                                        @unless ($worker->is_active)
                                            <flux:badge size="sm" color="zinc">Inactivo</flux:badge>
                                        @endunless
                                    </div>
                                    <flux:text class="mt-1 text-xs">
                                        {{ $worker->document_type }} {{ $worker->document_number }}
                                        · {{ $worker->jobPosition?->name ?? 'Sin cargo' }}
                                    </flux:text>
                                    <flux:text class="text-xs">
                                        {{ $worker->email ?: 'Sin correo' }}{{ $worker->phone ? ' · '.$worker->phone : '' }}
                                    </flux:text>
                                </div>
                                <div class="flex shrink-0 gap-1">
                                    <flux:button
                                        size="sm"
                                        variant="ghost"
                                        icon="clipboard-document-check"
                                        :href="route('evaluations.create', ['company' => $this->company->id, 'worker' => $worker->id])"
                                        wire:navigate
                                    />
                                    <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="openEditWorker({{ $worker->id }})" />
                                    <flux:button
                                        size="sm"
                                        variant="ghost"
                                        icon="trash"
                                        wire:click="deleteWorker({{ $worker->id }})"
                                        wire:confirm="¿Eliminar a {{ $worker->fullName() }}? También se eliminarán sus evaluaciones."
                                    />
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>

    <flux:modal name="cargo-modal" class="md:w-[30rem]">
        <form wire:submit="saveCargo" class="space-y-6">
            <div>
                <flux:heading size="lg">{{ $editingCargoId ? 'Editar cargo' : 'Nuevo cargo' }}</flux:heading>
                <flux:subheading>Define el puesto de trabajo dentro de la empresa.</flux:subheading>
            </div>

            <flux:input wire:model="cargoForm.name" label="Nombre del cargo" placeholder="Ej. Operario de maquinaria" required />
            <flux:textarea wire:model="cargoForm.description" label="Descripción" rows="3" placeholder="Funciones principales del cargo..." />
            <flux:switch wire:model="cargoForm.is_active" label="Cargo activo" />
            <flux:switch wire:model="cargoForm.shared" label="Cargo global compartido entre empresas" />

            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Cancelar</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Guardar</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="worker-modal" class="md:w-[40rem]">
        <form wire:submit="saveWorker" class="space-y-6">
            <div>
                <flux:heading size="lg">{{ $editingWorkerId ? 'Editar trabajador' : 'Nuevo trabajador' }}</flux:heading>
                <flux:subheading>Datos personales y laborales del trabajador.</flux:subheading>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="workerForm.first_name" label="Nombres" required />
                <flux:input wire:model="workerForm.last_name" label="Apellidos" required />
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <flux:select wire:model="workerForm.document_type" label="Tipo de documento">
                    <option value="DNI">DNI</option>
                    <option value="CE">Carné de extranjería</option>
                    <option value="Pasaporte">Pasaporte</option>
                </flux:select>
                <flux:input wire:model="workerForm.document_number" label="Número de documento" required />
                <flux:select wire:model="workerForm.job_position_id" label="Cargo">
                    <option value="">Sin cargo asignado</option>
                    @foreach ($this->company->availableJobPositions() as $cargo)
                        <option value="{{ $cargo->id }}">{{ $cargo->name }}{{ $cargo->isShared() ? ' (global)' : '' }}</option>
                    @endforeach
                </flux:select>
            </div>

            <div class="rounded-lg border border-dashed border-zinc-300 p-4 dark:border-zinc-600">
                @if ($showNewCargo)
                    <div class="space-y-3">
                        <div>
                            <flux:heading size="sm">Crear nuevo cargo</flux:heading>
                            <flux:subheading class="text-xs">Se registrará en esta empresa y quedará seleccionado para el trabajador.</flux:subheading>
                        </div>

                        <flux:input
                            wire:model="newCargoName"
                            label="Nombre del cargo"
                            placeholder="Ej. Supervisor de seguridad"
                            wire:keydown.enter.prevent="createCargoFromWorker"
                        />

                        <div class="flex justify-end gap-2">
                            <flux:button size="sm" variant="ghost" type="button" wire:click="toggleNewCargo">
                                Cancelar
                            </flux:button>
                            <flux:button size="sm" variant="primary" type="button" icon="plus" wire:click="createCargoFromWorker">
                                Crear y asignar
                            </flux:button>
                        </div>
                    </div>
                @else
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <flux:text class="text-xs">¿El cargo del trabajador no está en la lista?</flux:text>
                        <flux:button size="sm" variant="ghost" type="button" icon="plus" wire:click="toggleNewCargo">
                            Crear nuevo cargo
                        </flux:button>
                    </div>
                @endif
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="workerForm.email" type="email" label="Correo electrónico" />
                <flux:input wire:model="workerForm.phone" label="Teléfono" />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="workerForm.birth_date" type="date" label="Fecha de nacimiento" />
                <flux:select wire:model="workerForm.gender" label="Género">
                    <option value="">Sin especificar</option>
                    <option value="F">Femenino</option>
                    <option value="M">Masculino</option>
                    <option value="Otro">Otro</option>
                </flux:select>
            </div>

            <flux:switch wire:model="workerForm.is_active" label="Trabajador activo" />

            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Cancelar</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Guardar</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
