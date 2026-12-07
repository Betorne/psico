<?php

use App\Models\Company;
use App\Models\JobPosition;
use App\Models\User;
use Livewire\Livewire;

it('allows a global shared cargo across companies', function () {
    $this->seed();

    $companies = Company::query()->take(2)->get();

    expect($companies->count())->toBeGreaterThanOrEqual(2);

    $cargo = JobPosition::query()->create([
        'name' => 'Cargo compartido',
        'description' => null,
        'is_active' => true,
        'company_id' => null,
    ]);

    expect($cargo->isShared())->toBeTrue()
        ->and($companies[0]->fresh()->availableJobPositions()->contains('id', $cargo->id))->toBeTrue()
        ->and($companies[1]->fresh()->availableJobPositions()->contains('id', $cargo->id))->toBeTrue();
});

it('creates a shared cargo from the company builder', function () {
    $this->seed();

    $user = User::query()->where('email', 'admin@psico.test')->firstOrFail();
    $company = Company::query()->firstOrFail();

    $this->actingAs($user);

    Livewire::test('pages::companies.show', ['company' => $company])
        ->set('cargoForm.name', 'Supervisor global')
        ->set('cargoForm.description', null)
        ->set('cargoForm.is_active', true)
        ->set('cargoForm.shared', true)
        ->call('saveCargo')
        ->assertHasNoErrors();

    $cargo = JobPosition::query()->where('name', 'Supervisor global')->firstOrFail();

    expect($cargo->company_id)->toBeNull()
        ->and($cargo->isShared())->toBeTrue()
        ->and(Company::query()->first()->fresh()->availableJobPositions()->contains('id', $cargo->id))->toBeTrue();
});
