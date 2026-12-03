<?php

use App\Models\Evaluation;
use App\Models\PsychologistProfile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::view('/', 'welcome')->name('home');

Route::livewire('cuestionario/{token}', 'pages::questionnaires.public')->name('questionnaires.public');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('dashboard', 'pages::dashboard')->name('dashboard');
});

Route::middleware(['auth'])->group(function () {
    Route::livewire('companies', 'pages::companies.index')->name('companies.index');
    Route::livewire('companies/{company}', 'pages::companies.show')->name('companies.show');

    Route::livewire('evaluation-types', 'pages::evaluation-types.index')->name('evaluation-types.index');
    Route::livewire('evaluation-types/{evaluationType}/questionnaire', 'pages::evaluation-types.questionnaire')->name('evaluation-types.questionnaire');

    Route::livewire('evaluation-groups', 'pages::evaluation-groups.index')->name('evaluation-groups.index');

    Route::livewire('evaluations', 'pages::evaluations.index')->name('evaluations.index');
    Route::livewire('evaluations/create', 'pages::evaluations.create')->name('evaluations.create');
    Route::livewire('evaluations/{evaluation}', 'pages::evaluations.show')->name('evaluations.show');
    Route::get('evaluations/{evaluation}/certificate', function (Evaluation $evaluation) {
        abort_unless($evaluation->certificate_code && $evaluation->isCertificateReady(), 404);

        $evaluation->load(['company', 'worker', 'jobPosition', 'group', 'items.type']);

        $signer = $evaluation->certificate_signer
            ?? PsychologistProfile::current()?->certificateData();

        if (filled($signer['signature_path'] ?? null)
            && Storage::disk('public')->exists($signer['signature_path'])) {
            $signer['signature_url'] = asset('storage/'.$signer['signature_path']);
        }

        return view('certificates.evaluation', [
            'evaluation' => $evaluation,
            'signer' => $signer,
        ]);
    })->name('evaluations.certificate');
});

require __DIR__.'/settings.php';
