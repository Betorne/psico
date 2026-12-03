<?php

use App\Models\PsychologistProfile;
use Flux\Flux;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Title('Psicólogo y firma')] class extends Component {
    use WithFileUploads;

    public string $name = '';

    public string $professional_title = '';

    public string $license_number = '';

    public string $email = '';

    public string $phone = '';

    public string $institution = '';

    public ?string $signature_path = null;

    public $signature = null;

    public function mount(): void
    {
        $profile = PsychologistProfile::current();

        if (! $profile) {
            return;
        }

        $this->name = $profile->name;
        $this->professional_title = $profile->professional_title ?? '';
        $this->license_number = $profile->license_number ?? '';
        $this->email = $profile->email ?? '';
        $this->phone = $profile->phone ?? '';
        $this->institution = $profile->institution ?? '';
        $this->signature_path = $profile->signature_path;
    }

    public function save(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'professional_title' => ['nullable', 'string', 'max:255'],
            'license_number' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'institution' => ['nullable', 'string', 'max:255'],
            'signature' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ]);

        $profile = PsychologistProfile::current() ?? new PsychologistProfile;

        if ($this->signature) {
            if (filled($profile->signature_path)) {
                Storage::disk('public')->delete($profile->signature_path);
            }

            $validated['signature_path'] = $this->signature->store('signatures', 'public');
        }

        $profile->fill(collect($validated)->except('signature')->all())->save();

        $this->signature = null;
        $this->signature_path = $profile->signature_path;

        Flux::toast(variant: 'success', text: 'Datos del psicólogo guardados.');
    }

    public function removeSignature(): void
    {
        $profile = PsychologistProfile::current();

        if (! $profile || ! filled($profile->signature_path)) {
            return;
        }

        Storage::disk('public')->delete($profile->signature_path);
        $profile->update(['signature_path' => null]);

        $this->signature = null;
        $this->signature_path = null;

        Flux::toast(variant: 'success', text: 'Firma digital eliminada.');
    }

    public function currentSignatureUrl(): ?string
    {
        if (! filled($this->signature_path) || ! Storage::disk('public')->exists($this->signature_path)) {
            return null;
        }

        return asset('storage/'.$this->signature_path);
    }
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Psicólogo y firma') }}</flux:heading>

    <x-pages::settings.layout
        heading="Psicólogo y firma"
        subheading="Estos datos y la firma digital se incluirán en los certificados de validación."
    >
        <form wire:submit="save" class="my-6 w-full space-y-6">
            <flux:input
                wire:model="name"
                label="Nombre completo"
                placeholder="Ej. Dra. María González Pérez"
                required
                autofocus
                autocomplete="name"
            />

            <div class="grid gap-6 sm:grid-cols-2">
                <flux:input
                    wire:model="professional_title"
                    label="Título profesional"
                    placeholder="Ej. Psicóloga clínica"
                />

                <flux:input
                    wire:model="license_number"
                    label="Registro profesional"
                    placeholder="Ej. 123456"
                />
            </div>

            <div class="grid gap-6 sm:grid-cols-2">
                <flux:input
                    wire:model="email"
                    label="Correo electrónico"
                    type="email"
                    placeholder="psicologo@empresa.cl"
                    autocomplete="email"
                />

                <flux:input
                    wire:model="phone"
                    label="Teléfono"
                    placeholder="+56 9 1234 5678"
                    autocomplete="tel"
                />
            </div>

            <flux:input
                wire:model="institution"
                label="Institución o centro"
                placeholder="Ej. Clínica San Rafael"
            />

            <flux:field>
                <flux:label>Firma digital</flux:label>
                <flux:description>
                    Sube una imagen PNG, JPG o WebP de tu firma con fondo transparente o blanco (máximo 2 MB).
                </flux:description>

                @if ($signature)
                    <div class="mt-3 rounded-lg border border-zinc-200 bg-white p-3 dark:border-zinc-700">
                        <img
                            src="{{ $signature->temporaryUrl() }}"
                            alt="Vista previa de la firma"
                            class="mx-auto max-h-32 object-contain"
                        >
                    </div>
                @elseif ($this->currentSignatureUrl())
                    <div class="mt-3 rounded-lg border border-zinc-200 bg-white p-3 dark:border-zinc-700">
                        <img
                            src="{{ $this->currentSignatureUrl() }}"
                            alt="Firma digital registrada"
                            class="mx-auto max-h-32 object-contain"
                        >
                    </div>

                    <div class="mt-3">
                        <flux:button
                            type="button"
                            variant="subtle"
                            size="sm"
                            icon="trash"
                            wire:click="removeSignature"
                            wire:confirm="¿Eliminar la firma digital registrada?"
                        >
                            Quitar firma
                        </flux:button>
                    </div>
                @endif

                <flux:input
                    wire:model="signature"
                    type="file"
                    accept="image/png,image/jpeg,image/webp"
                    class="mt-3"
                />

                <flux:error name="signature" />
            </flux:field>

            <flux:button variant="primary" type="submit" class="w-full sm:w-auto">
                Guardar datos
            </flux:button>
        </form>

        <flux:callout icon="information-circle">
            <flux:callout.text>
                El nombre, título, registro profesional, institución y firma se mostrarán en el certificado
                de validación. Si emites un certificado, se guardará una copia de estos datos en esa emisión.
            </flux:callout.text>
        </flux:callout>
    </x-pages::settings.layout>
</section>
