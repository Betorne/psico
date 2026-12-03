<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class PsychologistProfile extends Model
{
    protected $fillable = [
        'name',
        'professional_title',
        'license_number',
        'email',
        'phone',
        'institution',
        'signature_path',
    ];

    public static function current(): ?self
    {
        return static::query()->oldest('id')->first();
    }

    public function hasSignature(): bool
    {
        return filled($this->signature_path)
            && Storage::disk('public')->exists($this->signature_path);
    }

    public function signatureUrl(): ?string
    {
        return $this->hasSignature()
            ? asset('storage/'.$this->signature_path)
            : null;
    }

    public function credentials(): string
    {
        return collect([
            $this->professional_title,
            filled($this->license_number) ? 'Reg. '.$this->license_number : null,
        ])->filter()->implode(' · ');
    }

    public function contactLine(): string
    {
        return collect([$this->email, $this->phone])->filter()->implode(' · ');
    }

    /**
     * @return array<string, string|null>
     */
    public function certificateData(): array
    {
        return [
            'name' => $this->name,
            'professional_title' => $this->professional_title,
            'license_number' => $this->license_number,
            'email' => $this->email,
            'phone' => $this->phone,
            'institution' => $this->institution,
            'signature_path' => $this->signature_path,
        ];
    }
}
