<?php

use App\Models\Company;
use Flux\Flux;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Empresas')] class extends Component {
    public string $search = '';

    public ?int $editingId = null;

    public array $form = [
        'name' => '',
        'tax_id' => '',
        'email' => '',
        'phone' => '',
        'address' => '',
        'is_active' => true,
    ];

    public function openCreate(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->form = [
            'name' => '',
            'tax_id' => '',
            'email' => '',
            'phone' => '',
            'address' => '',
            'is_active' => true,
        ];

        Flux::modal('company-modal')->show();
    }

    public function openEdit(int $companyId): void
    {
        $company = Company::query()->findOrFail($companyId);

        $this->resetValidation();
        $this->editingId = $company->id;
        $this->form = [
            'name' => $company->name,
            'tax_id' => $company->tax_id ?? '',
            'email' => $company->email ?? '',
            'phone' => $company->phone ?? '',
            'address' => $company->address ?? '',
            'is_active' => $company->is_active,
        ];

        Flux::modal('company-modal')->show();
    }

    public function save(): void
    {
        $validated = $this->validate([
            'form.name' => ['required', 'string', 'max:255'],
            'form.tax_id' => ['nullable', 'string', 'max:30', Rule::unique('companies', 'tax_id')->ignore($this->editingId)],
            'form.email' => ['nullable', 'email', 'max:255'],
            'form.phone' => ['nullable', 'string', 'max:30'],
            'form.address' => ['nullable', 'string', 'max:255'],
            'form.is_active' => ['boolean'],
        ]);

        $data = $validated['form'];
        $data['tax_id'] = filled($data['tax_id'] ?? null) ? $data['tax_id'] : null;

        if ($this->editingId) {
            Company::query()->findOrFail($this->editingId)->update($data);
            $message = 'Empresa actualizada correctamente.';
        } else {
            Company::create($data);
            $message = 'Empresa registrada correctamente.';
        }

        $this->editingId = null;
        unset($this->companies);

        Flux::modal('company-modal')->close();
        Flux::toast(variant: 'success', text: $message);
    }

    public function delete(int $companyId): void
    {
        Company::query()->findOrFail($companyId)->delete();

        unset($this->companies);

        Flux::toast(variant: 'success', text: 'Empresa eliminada junto con sus trabajadores y evaluaciones.');
    }

    #[Computed]
    public function companies()
    {
        $term = '%'.trim($this->search).'%';

        return Company::query()
            ->when(trim($this->search) !== '', function ($query) use ($term) {
                $query->where(function ($query) use ($term) {
                    $query->where('name', 'like', $term)
                        ->orWhere('tax_id', 'like', $term)
                        ->orWhere('email', 'like', $term);
                });
            })
            ->withCount(['workers', 'jobPositions', 'evaluations'])
            ->orderBy('name')
            ->get();
    }
}; ?>

<div class="flex flex-col gap-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <flux:heading size="xl">Empresas</flux:heading>
                <flux:subheading>Organizaciones registradas y su personal.</flux:subheading>
            </div>

            <flux:button variant="primary" icon="plus" wire:click="openCreate">
                Nueva empresa
            </flux:button>
        </div>

        <div class="max-w-sm">
            <flux:input
                wire:model.live.debounce.300ms="search"
                icon="magnifying-glass"
                placeholder="Buscar por nombre, RUT o correo..."
                clearable
            />
        </div>

        @if ($this->companies->isEmpty())
            <div class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-zinc-300 py-16 text-center dark:border-zinc-700">
                <flux:icon.building-office class="size-10 text-zinc-400" />
                <flux:heading>No hay empresas registradas</flux:heading>
                <flux:text>Registra tu primera empresa para comenzar a gestionar trabajadores y evaluaciones.</flux:text>
                <flux:button variant="primary" icon="plus" wire:click="openCreate">Registrar empresa</flux:button>
            </div>
        @else
            <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
                <flux:table>
                    <flux:table.columns>
                        <flux:table.column>Empresa</flux:table.column>
                        <flux:table.column>Trabajadores</flux:table.column>
                        <flux:table.column>Cargos</flux:table.column>
                        <flux:table.column>Evaluaciones</flux:table.column>
                        <flux:table.column>Estado</flux:table.column>
                        <flux:table.column></flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @foreach ($this->companies as $company)
                            <flux:table.row :key="$company->id">
                                <flux:table.cell>
                                    <div class="flex flex-col">
                                        <flux:link :href="route('companies.show', $company)" wire:navigate class="font-medium">
                                            {{ $company->name }}
                                        </flux:link>
                                        <flux:text class="text-xs">
                                            {{ $company->tax_id ?: 'Sin RUT registrado' }}
                                        </flux:text>
                                    </div>
                                </flux:table.cell>
                                <flux:table.cell>{{ $company->workers_count }}</flux:table.cell>
                                <flux:table.cell>{{ $company->job_positions_count }}</flux:table.cell>
                                <flux:table.cell>{{ $company->evaluations_count }}</flux:table.cell>
                                <flux:table.cell>
                                    <flux:badge size="sm" :color="$company->is_active ? 'green' : 'zinc'">
                                        {{ $company->is_active ? 'Activa' : 'Inactiva' }}
                                    </flux:badge>
                                </flux:table.cell>
                                <flux:table.cell class="text-end">
                                    <div class="flex items-center justify-end gap-1">
                                        <flux:button size="sm" variant="ghost" icon="eye" :href="route('companies.show', $company)" wire:navigate>
                                            Ver
                                        </flux:button>
                                        <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="openEdit({{ $company->id }})">
                                            Editar
                                        </flux:button>
                                        <flux:button
                                            size="sm"
                                            variant="ghost"
                                            icon="trash"
                                            wire:click="delete({{ $company->id }})"
                                            wire:confirm="¿Eliminar la empresa {{ $company->name }}? Se eliminarán también sus trabajadores y evaluaciones."
                                        />
                                    </div>
                                </flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>
            </div>
        @endif

    <flux:modal name="company-modal" class="md:w-[32rem]">
        <form wire:submit="save" class="space-y-6">
            <div>
                <flux:heading size="lg">{{ $editingId ? 'Editar empresa' : 'Nueva empresa' }}</flux:heading>
                <flux:subheading>Datos generales de la organización.</flux:subheading>
            </div>

            <flux:input wire:model="form.name" label="Razón social" placeholder="Ej. Constructora Andes S.A.C." required />
            <flux:input wire:model="form.tax_id" label="RUT / DNI" placeholder="Ej. 12.345.678-9" />
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="form.email" type="email" label="Correo de contacto" placeholder="rrhh@empresa.com" />
                <flux:input wire:model="form.phone" label="Teléfono" placeholder="+51 999 999 999" />
            </div>
            <flux:input wire:model="form.address" label="Dirección" placeholder="Av. Principal 123" />
            <flux:switch wire:model="form.is_active" label="Empresa activa" description="Las empresas inactivas no aparecerán al generar evaluaciones." />

            <div class="flex items-center justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="ghost">Cancelar</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary">Guardar</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
