<?php

use App\Models\EvaluationType;
use Flux\Flux;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Tipos de evaluación')] class extends Component {
    public const CATEGORIES = [
        'Entrevista',
        'Personalidad',
        'Clínica',
        'Inteligencia',
        'Atención',
        'Laboral',
        'Proyectiva',
        'Competencias',
    ];

    public string $search = '';

    public string $category = '';

    public ?int $editingId = null;

    public array $form = [
        'code' => '',
        'name' => '',
        'category' => 'Personalidad',
        'description' => '',
        'duration_minutes' => 30,
        'is_active' => true,
    ];

    public function categories(): array
    {
        return self::CATEGORIES;
    }

    public function openCreate(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->form = [
            'code' => '',
            'name' => '',
            'category' => 'Personalidad',
            'description' => '',
            'duration_minutes' => 30,
            'is_active' => true,
        ];

        Flux::modal('type-modal')->show();
    }

    public function openEdit(int $typeId): void
    {
        $type = EvaluationType::query()->findOrFail($typeId);

        $this->resetValidation();
        $this->editingId = $type->id;
        $this->form = [
            'code' => $type->code,
            'name' => $type->name,
            'category' => $type->category,
            'description' => $type->description ?? '',
            'duration_minutes' => $type->duration_minutes,
            'is_active' => $type->is_active,
        ];

        Flux::modal('type-modal')->show();
    }

    public function save(): void
    {
        $validated = $this->validate([
            'form.code' => ['required', 'string', 'max:30', Rule::unique('evaluation_types', 'code')->ignore($this->editingId)],
            'form.name' => ['required', 'string', 'max:255'],
            'form.category' => ['required', 'string', 'in:'.implode(',', self::CATEGORIES)],
            'form.description' => ['nullable', 'string', 'max:2000'],
            'form.duration_minutes' => ['required', 'integer', 'min:1', 'max:600'],
            'form.is_active' => ['boolean'],
        ]);

        $data = $validated['form'];
        $data['code'] = strtoupper($data['code']);

        if ($this->editingId) {
            EvaluationType::query()->findOrFail($this->editingId)->update($data);
            $message = 'Tipo de evaluación actualizado.';
        } else {
            EvaluationType::create($data);
            $message = 'Tipo de evaluación registrado.';
        }

        $this->editingId = null;
        unset($this->types);

        Flux::modal('type-modal')->close();
        Flux::toast(variant: 'success', text: $message);
    }

    public function delete(int $typeId): void
    {
        $type = EvaluationType::query()->withCount('items')->findOrFail($typeId);

        if ($type->items_count > 0) {
            Flux::toast(
                variant: 'danger',
                text: 'No se puede eliminar: el tipo de evaluación ya forma parte de evaluaciones generadas.',
            );

            return;
        }

        $type->groups()->detach();
        $type->delete();

        unset($this->types);

        Flux::toast(variant: 'success', text: 'Tipo de evaluación eliminado.');
    }

    #[Computed]
    public function types()
    {
        $term = '%'.trim($this->search).'%';

        return EvaluationType::query()
            ->withCount('groups')
            ->with(['questionnaire' => fn ($query) => $query->withCount('questions')])
            ->when(trim($this->search) !== '', function ($query) use ($term) {
                $query->where(function ($query) use ($term) {
                    $query->where('code', 'like', $term)
                        ->orWhere('name', 'like', $term)
                        ->orWhere('description', 'like', $term);
                });
            })
            ->when($this->category !== '', fn ($query) => $query->where('category', $this->category))
            ->orderBy('category')
            ->orderBy('name')
            ->get();
    }
}; ?>

<div class="flex flex-col gap-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <flux:heading size="xl">Tipos de evaluación</flux:heading>
                <flux:subheading>Pruebas y herramientas psicológicas disponibles.</flux:subheading>
            </div>

            <flux:button variant="primary" icon="plus" wire:click="openCreate">
                Nuevo tipo
            </flux:button>
        </div>

        <div class="flex flex-col gap-3 sm:flex-row">
            <div class="w-full max-w-sm">
                <flux:input
                    wire:model.live.debounce.300ms="search"
                    icon="magnifying-glass"
                    placeholder="Buscar por código o nombre..."
                    clearable
                />
            </div>
            <div class="w-full sm:w-56">
                <flux:select wire:model.live="category" placeholder="Todas las categorías">
                    <option value="">Todas las categorías</option>
                    @foreach ($this->categories() as $item)
                        <option value="{{ $item }}">{{ $item }}</option>
                    @endforeach
                </flux:select>
            </div>
        </div>

        @if ($this->types->isEmpty())
            <div class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-zinc-300 py-16 text-center dark:border-zinc-700">
                <flux:icon.clipboard-document-list class="size-10 text-zinc-400" />
                <flux:heading>No hay tipos de evaluación</flux:heading>
                <flux:text>Registra las pruebas psicológicas que podrás agrupar por cargo.</flux:text>
                <flux:button variant="primary" icon="plus" wire:click="openCreate">Registrar tipo</flux:button>
            </div>
        @else
            <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
                <flux:table>
                    <flux:table.columns>
                        <flux:table.column>Código</flux:table.column>
                        <flux:table.column>Evaluación</flux:table.column>
                        <flux:table.column>Categoría</flux:table.column>
                        <flux:table.column>Duración</flux:table.column>
                        <flux:table.column>Baterías</flux:table.column>
                        <flux:table.column>Cuestionario</flux:table.column>
                        <flux:table.column>Estado</flux:table.column>
                        <flux:table.column></flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @foreach ($this->types as $type)
                            <flux:table.row :key="$type->id">
                                <flux:table.cell>
                                    <flux:badge color="zinc" size="sm">{{ $type->code }}</flux:badge>
                                </flux:table.cell>
                                <flux:table.cell>
                                    <div class="flex flex-col">
                                        <span class="font-medium">{{ $type->name }}</span>
                                        <flux:text class="max-w-md truncate text-xs">{{ $type->description ?: 'Sin descripción' }}</flux:text>
                                    </div>
                                </flux:table.cell>
                                <flux:table.cell>
                                    <flux:badge size="sm" color="blue">{{ $type->category }}</flux:badge>
                                </flux:table.cell>
                                <flux:table.cell>{{ $type->duration_minutes }} min</flux:table.cell>
                                <flux:table.cell>{{ $type->groups_count }}</flux:table.cell>
                                <flux:table.cell>
                                    @if ($type->questionnaire)
                                        <div class="flex flex-col gap-1">
                                            <flux:badge size="sm" color="green">
                                                {{ $type->questionnaire->questions_count }} preguntas
                                            </flux:badge>
                                            <flux:link
                                                :href="route('evaluation-types.questionnaire', $type)"
                                                wire:navigate
                                                class="text-xs"
                                            >
                                                Editar cuestionario
                                            </flux:link>
                                        </div>
                                    @else
                                        <flux:link
                                            :href="route('evaluation-types.questionnaire', $type)"
                                            wire:navigate
                                            class="inline-flex items-center gap-1 text-xs"
                                        >
                                            <flux:icon.plus class="size-3" />
                                            Crear cuestionario
                                        </flux:link>
                                    @endif
                                </flux:table.cell>
                                <flux:table.cell>
                                    <flux:badge size="sm" :color="$type->is_active ? 'green' : 'zinc'">
                                        {{ $type->is_active ? 'Activo' : 'Inactivo' }}
                                    </flux:badge>
                                </flux:table.cell>
                                <flux:table.cell class="text-end">
                                    <div class="flex justify-end gap-1">
                                        <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="openEdit({{ $type->id }})" />
                                        <flux:button
                                            size="sm"
                                            variant="ghost"
                                            icon="trash"
                                            wire:click="delete({{ $type->id }})"
                                            wire:confirm="¿Eliminar el tipo de evaluación {{ $type->name }}?"
                                        />
                                    </div>
                                </flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>
            </div>
        @endif

    <flux:modal name="type-modal" class="md:w-[34rem]">
        <form wire:submit="save" class="space-y-6">
            <div>
                <flux:heading size="lg">{{ $editingId ? 'Editar tipo de evaluación' : 'Nuevo tipo de evaluación' }}</flux:heading>
                <flux:subheading>Define la prueba que podrá incluirse en una batería.</flux:subheading>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <flux:input wire:model="form.code" label="Código" placeholder="PSI-13" required />
                <div class="sm:col-span-2">
                    <flux:input wire:model="form.name" label="Nombre" placeholder="Ej. Test de personalidad" required />
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:select wire:model="form.category" label="Categoría">
                    @foreach ($this->categories() as $item)
                        <option value="{{ $item }}">{{ $item }}</option>
                    @endforeach
                </flux:select>
                <flux:input wire:model="form.duration_minutes" type="number" min="1" max="600" label="Duración (minutos)" required />
            </div>

            <flux:textarea wire:model="form.description" label="Descripción" rows="3" placeholder="¿Qué mide esta evaluación?" />
            <flux:switch wire:model="form.is_active" label="Disponible para nuevas baterías" />

            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Cancelar</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Guardar</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
