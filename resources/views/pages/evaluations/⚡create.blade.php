<?php

use App\Enums\EvaluationStatus;
use App\Models\Company;
use App\Models\Evaluation;
use App\Models\EvaluationGroup;
use App\Models\JobPosition;
use App\Models\Worker;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Nueva evaluación')] class extends Component {
    public $company_id = '';

    public $worker_id = '';

    public $job_position_id = '';

    public $evaluation_group_id = '';

    public string $scheduled_for = '';

    public string $notes = '';

    public function mount(): void
    {
        $this->scheduled_for = now()->toDateString();

        $companyId = (int) request()->integer('company');
        $workerId = (int) request()->integer('worker');

        if ($workerId > 0) {
            $worker = Worker::query()->find($workerId);

            if ($worker) {
                $this->company_id = (string) $worker->company_id;
                $this->worker_id = (string) $worker->id;
                $this->job_position_id = $worker->job_position_id ? (string) $worker->job_position_id : '';
                $this->evaluation_group_id = $this->job_position_id !== ''
                    ? (string) ($this->availableGroups->first()?->id ?? '')
                    : '';

                return;
            }
        }

        if ($companyId > 0 && Company::query()->whereKey($companyId)->exists()) {
            $this->company_id = (string) $companyId;
        }
    }

    public function updatedCompanyId(): void
    {
        $this->worker_id = '';
        $this->job_position_id = '';
        $this->evaluation_group_id = '';

        unset($this->workers, $this->jobPositions, $this->availableGroups, $this->selectedGroup, $this->selectedWorker);
    }

    public function updatedWorkerId(): void
    {
        $worker = Worker::query()->find($this->worker_id);

        $this->job_position_id = '';
        $this->evaluation_group_id = '';

        if ($worker) {
            $this->company_id = (string) $worker->company_id;
            $this->job_position_id = $worker->job_position_id ? (string) $worker->job_position_id : '';

            if ($this->job_position_id !== '') {
                $this->evaluation_group_id = (string) ($this->availableGroups->first()?->id ?? '');
            }
        }

        unset($this->jobPositions, $this->availableGroups, $this->selectedGroup, $this->selectedWorker);
    }

    public function updatedJobPositionId(): void
    {
        $this->evaluation_group_id = (string) ($this->availableGroups->first()?->id ?? '');

        unset($this->availableGroups, $this->selectedGroup);
    }

    public function updatedEvaluationGroupId(): void
    {
        unset($this->selectedGroup);
    }

    #[Computed]
    public function companies()
    {
        return Company::query()->where('is_active', true)->orderBy('name')->get();
    }

    #[Computed]
    public function workers()
    {
        if (! $this->company_id) {
            return collect();
        }

        return Worker::query()
            ->where('company_id', $this->company_id)
            ->where('is_active', true)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();
    }

    #[Computed]
    public function jobPositions()
    {
        if (! $this->company_id) {
            return collect();
        }

        return JobPosition::query()
            ->where(fn ($query) => $query->whereNull('company_id')->orWhere('company_id', $this->company_id))
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function availableGroups()
    {
        if (! $this->job_position_id) {
            return collect();
        }

        return EvaluationGroup::query()
            ->where('is_active', true)
            ->whereHas('jobPositions', fn ($query) => $query->whereKey($this->job_position_id))
            ->with('types')
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function selectedGroup(): ?EvaluationGroup
    {
        if (! $this->evaluation_group_id) {
            return null;
        }

        return EvaluationGroup::query()
            ->with('types')
            ->find($this->evaluation_group_id);
    }

    #[Computed]
    public function selectedWorker(): ?Worker
    {
        if (! $this->worker_id) {
            return null;
        }

        return Worker::query()
            ->with(['jobPosition', 'company'])
            ->find($this->worker_id);
    }

    public function generate(): void
    {
        $this->validate([
            'company_id' => ['required', Rule::exists('companies', 'id')],
            'worker_id' => ['required', Rule::exists('workers', 'id')],
            'job_position_id' => [
                'required',
                Rule::exists('job_positions', 'id'),
            ],
            'evaluation_group_id' => ['required', Rule::exists('evaluation_groups', 'id')],
            'scheduled_for' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $worker = Worker::query()->find($this->worker_id);

        if (! $worker || (int) $worker->company_id !== (int) $this->company_id) {
            $this->addError('worker_id', 'El trabajador seleccionado no pertenece a la empresa.');

            return;
        }

        $group = EvaluationGroup::query()
            ->with('types')
            ->whereHas('jobPositions', fn ($query) => $query->whereKey($this->job_position_id))
            ->find($this->evaluation_group_id);

        if (! $group) {
            $this->addError('evaluation_group_id', 'La agrupación seleccionada no está asignada al cargo elegido.');

            return;
        }

        if ($group->types->isEmpty()) {
            $this->addError('evaluation_group_id', 'La agrupación no contiene tipos de evaluación.');

            return;
        }

        $evaluation = DB::transaction(function () use ($worker, $group) {
            $evaluation = Evaluation::create([
                'company_id' => $this->company_id,
                'worker_id' => $worker->id,
                'job_position_id' => $this->job_position_id,
                'evaluation_group_id' => $group->id,
                'code' => Evaluation::nextCode(),
                'status' => EvaluationStatus::Pending,
                'scheduled_for' => $this->scheduled_for ?: null,
                'notes' => filled($this->notes) ? $this->notes : null,
            ]);

            foreach ($group->types as $type) {
                $evaluation->items()->create([
                    'evaluation_type_id' => $type->id,
                    'status' => EvaluationStatus::Pending,
                ]);
            }

            return $evaluation;
        });

        Flux::toast(variant: 'success', text: 'Evaluación generada correctamente.');

        $this->redirectRoute('evaluations.show', $evaluation, navigate: true);
    }
}; ?>

<div class="flex flex-col gap-6">
        <div class="flex flex-col gap-2">
            <flux:button variant="ghost" size="sm" icon="arrow-left" :href="route('evaluations.index')" wire:navigate class="-ms-2 w-fit">
                Evaluaciones
            </flux:button>
            <flux:heading size="xl">Generar evaluación psicológica</flux:heading>
            <flux:subheading>Selecciona la empresa, el trabajador y el cargo para cargar la batería de evaluación correspondiente.</flux:subheading>
        </div>

        <form wire:submit="generate" class="grid items-start gap-6 lg:grid-cols-3">
            <div class="space-y-6 rounded-xl border border-zinc-200 p-6 lg:col-span-2 dark:border-zinc-700">
                <div class="space-y-4">
                    <div class="flex items-center gap-2">
                        <flux:badge size="sm" color="zinc">1</flux:badge>
                        <flux:heading size="lg">Empresa y trabajador</flux:heading>
                    </div>

                    <flux:select wire:model.live="company_id" label="Empresa">
                        <option value="">Selecciona una empresa</option>
                        @foreach ($this->companies as $company)
                            <option value="{{ $company->id }}">{{ $company->name }}</option>
                        @endforeach
                    </flux:select>

                    <flux:select wire:model.live="worker_id" label="Trabajador" :disabled="! $company_id">
                        <option value="">Selecciona un trabajador</option>
                        @foreach ($this->workers as $worker)
                            <option value="{{ $worker->id }}">
                                {{ $worker->fullName() }} · {{ $worker->document_number }}
                            </option>
                        @endforeach
                    </flux:select>

                    @if ($company_id && $this->workers->isEmpty())
                        <flux:callout variant="warning" icon="exclamation-triangle">
                            <flux:callout.text>
                                La empresa no tiene trabajadores activos.
                                <flux:link :href="route('companies.show', $company_id)" wire:navigate>Registrar trabajador</flux:link>
                            </flux:callout.text>
                        </flux:callout>
                    @endif
                </div>

                <flux:separator />

                <div class="space-y-4">
                    <div class="flex items-center gap-2">
                        <flux:badge size="sm" color="zinc">2</flux:badge>
                        <flux:heading size="lg">Cargo y agrupación</flux:heading>
                    </div>

                    <flux:select wire:model.live="job_position_id" label="Cargo" :disabled="! $worker_id">
                        <option value="">Selecciona un cargo</option>
                        @foreach ($this->jobPositions as $position)
                            <option value="{{ $position->id }}">{{ $position->name }}</option>
                        @endforeach
                    </flux:select>

                    <flux:select wire:model.live="evaluation_group_id" label="Agrupación de evaluación" :disabled="! $job_position_id">
                        <option value="">Selecciona una agrupación</option>
                        @foreach ($this->availableGroups as $group)
                            <option value="{{ $group->id }}">{{ $group->name }} ({{ $group->types->count() }} pruebas)</option>
                        @endforeach
                    </flux:select>

                    @if ($job_position_id && $this->availableGroups->isEmpty())
                        <flux:callout variant="warning" icon="exclamation-triangle">
                            <flux:callout.text>
                                El cargo seleccionado no tiene una agrupación asignada.
                                <flux:link :href="route('evaluation-groups.index')" wire:navigate>Configurar agrupaciones</flux:link>
                            </flux:callout.text>
                        </flux:callout>
                    @endif
                </div>

                <flux:separator />

                <div class="space-y-4">
                    <div class="flex items-center gap-2">
                        <flux:badge size="sm" color="zinc">3</flux:badge>
                        <flux:heading size="lg">Programación</flux:heading>
                    </div>

                    <flux:input wire:model="scheduled_for" type="date" label="Fecha programada" />
                    <flux:textarea wire:model="notes" label="Observaciones" rows="3" placeholder="Indicaciones para la aplicación de las pruebas..." />
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-zinc-200 pt-4 dark:border-zinc-700">
                    <flux:button variant="ghost" :href="route('evaluations.index')" wire:navigate>Cancelar</flux:button>
                    <flux:button type="submit" variant="primary" icon="sparkles" :disabled="! $this->selectedGroup">
                        Generar evaluación
                    </flux:button>
                </div>
            </div>

            <div class="space-y-4 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
                <div>
                    <flux:heading size="lg">Resumen</flux:heading>
                    <flux:subheading>La evaluación se creará con las pruebas de la agrupación seleccionada.</flux:subheading>
                </div>

                @if ($this->selectedWorker)
                    <div class="rounded-lg bg-zinc-50 p-4 dark:bg-zinc-800/60">
                        <flux:text class="text-xs uppercase tracking-wide">Trabajador</flux:text>
                        <div class="font-medium">{{ $this->selectedWorker->fullName() }}</div>
                        <flux:text class="text-xs">
                            {{ $this->selectedWorker->document_type }} {{ $this->selectedWorker->document_number }}
                        </flux:text>
                        <flux:text class="mt-1 text-xs">{{ $this->selectedWorker->company?->name }}</flux:text>
                    </div>
                @endif

                @if ($this->selectedGroup)
                    <div class="flex items-center justify-between">
                        <flux:text class="text-sm font-medium">{{ $this->selectedGroup->name }}</flux:text>
                        <flux:badge size="sm" color="blue">
                            {{ $this->selectedGroup->types->count() }} pruebas · {{ $this->selectedGroup->totalMinutes() }} min
                        </flux:badge>
                    </div>

                    <div class="divide-y divide-zinc-200 overflow-hidden rounded-lg border border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
                        @foreach ($this->selectedGroup->types as $type)
                            <div class="flex items-start justify-between gap-3 p-3">
                                <div class="min-w-0">
                                    <div class="truncate text-sm font-medium">{{ $type->name }}</div>
                                    <flux:text class="text-xs">{{ $type->code }} · {{ $type->category }}</flux:text>
                                </div>
                                <flux:text class="shrink-0 text-xs">{{ $type->duration_minutes }} min</flux:text>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="rounded-lg border border-dashed border-zinc-300 p-6 text-center dark:border-zinc-700">
                        <flux:icon.clipboard-document-list class="mx-auto size-8 text-zinc-400" />
                        <flux:text class="mt-2 text-sm">
                            Selecciona empresa, trabajador, cargo y agrupación para ver el detalle de las pruebas.
                        </flux:text>
                    </div>
                @endif
            </div>
        </form>
    </div>
</div>
