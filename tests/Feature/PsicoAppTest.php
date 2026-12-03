<?php

use App\Enums\EvaluationStatus;
use App\Mail\QuestionnaireLinksMail;
use App\Models\Company;
use App\Models\Evaluation;
use App\Models\EvaluationItem;
use App\Models\EvaluationType;
use App\Models\JobPosition;
use App\Models\PsychologistProfile;
use App\Models\Questionnaire;
use App\Models\QuestionnaireLink;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;

it('renders every application page', function () {
    $this->seed();

    $user = User::query()->where('email', 'admin@psico.test')->firstOrFail();
    $company = Company::query()->firstOrFail();
    $evaluation = Evaluation::query()->firstOrFail();
    $beck = EvaluationType::query()->where('code', 'PSI-03')->firstOrFail();

    $this->actingAs($user);

    $pages = [
        '/dashboard',
        '/companies',
        '/companies/'.$company->id,
        '/evaluation-types',
        '/evaluation-types/'.$beck->id.'/questionnaire',
        '/evaluation-groups',
        '/evaluations',
        '/evaluations/create',
        '/evaluations/'.$evaluation->id,
        '/settings/psychologist',
    ];

    foreach ($pages as $page) {
        $this->get($page)->assertOk();
    }
});

it('generates an evaluation from the battery assigned to a cargo', function () {
    $this->seed();

    $user = User::query()->where('email', 'admin@psico.test')->firstOrFail();
    $worker = Worker::query()->whereHas('jobPosition.evaluationGroups')->firstOrFail();
    $group = $worker->jobPosition->evaluationGroups->first();

    $this->actingAs($user);

    Livewire::test('pages::evaluations.create')
        ->set('company_id', (string) $worker->company_id)
        ->set('worker_id', (string) $worker->id)
        ->set('job_position_id', (string) $worker->job_position_id)
        ->set('evaluation_group_id', (string) $group->id)
        ->call('generate')
        ->assertHasNoErrors();

    $evaluation = Evaluation::query()
        ->where('worker_id', $worker->id)
        ->latest('id')
        ->firstOrFail();

    expect($evaluation->items()->count())->toBe($group->types()->count());
});

it('stores results and completes an evaluation', function () {
    $this->seed();

    $user = User::query()->where('email', 'admin@psico.test')->firstOrFail();
    $evaluation = Evaluation::query()->where('status', 'pending')->with('items')->firstOrFail();

    $this->actingAs($user);

    $results = $evaluation->items->mapWithKeys(fn ($item) => [
        $item->id => [
            'status' => 'completed',
            'score' => 75,
            'percentile' => 60,
            'result' => 'Dentro del perfil esperado.',
        ],
    ])->all();

    Livewire::test('pages::evaluations.show', ['evaluation' => $evaluation])
        ->set('results', $results)
        ->call('saveResults')
        ->assertHasNoErrors();

    expect($evaluation->fresh()->status)->toBe(EvaluationStatus::Completed)
        ->and($evaluation->fresh()->items()->where('status', 'completed')->count())->toBe($evaluation->items()->count());
});

it('creates a cargo from the worker form and assigns it', function () {
    $this->seed();

    $user = User::query()->where('email', 'admin@psico.test')->firstOrFail();
    $company = Company::query()->firstOrFail();

    $this->actingAs($user);

    Livewire::test('pages::companies.show', ['company' => $company])
        ->call('openCreateWorker')
        ->set('newCargoName', 'Supervisor de seguridad')
        ->call('createCargoFromWorker')
        ->assertHasNoErrors();

    $cargo = JobPosition::query()
        ->where('company_id', $company->id)
        ->where('name', 'Supervisor de seguridad')
        ->first();

    expect($cargo)->not->toBeNull();
});

it('creates a questionnaire with scored multiple choice questions', function () {
    $this->seed();

    $user = User::query()->where('email', 'admin@psico.test')->firstOrFail();
    $type = EvaluationType::query()->where('code', 'PSI-01')->firstOrFail();

    expect($type->questionnaire)->toBeNull();

    $this->actingAs($user);

    Livewire::test('pages::evaluation-types.questionnaire', ['evaluationType' => $type])
        ->set('form.title', 'Entrevista estructurada')
        ->set('form.instructions', 'Responda con sinceridad.')
        ->set('questions', [
            [
                'id' => null,
                'text' => '¿Cómo describiría su estado de ánimo?',
                'options' => [
                    ['id' => null, 'label' => 'Muy bueno', 'score' => 0],
                    ['id' => null, 'label' => 'Bueno', 'score' => 2],
                    ['id' => null, 'label' => 'Regular', 'score' => 4],
                    ['id' => null, 'label' => 'Malo', 'score' => 7],
                ],
            ],
        ])
        ->call('save')
        ->assertHasNoErrors();

    $questionnaire = Questionnaire::query()
        ->where('evaluation_type_id', $type->id)
        ->with('questions.options')
        ->firstOrFail();

    expect($questionnaire->questions)->toHaveCount(1)
        ->and($questionnaire->questions->first()->options)->toHaveCount(4)
        ->and($questionnaire->maxScore())->toBe(7);
});

it('seeds the personality questionnaire with reverse scored items', function () {
    $this->seed();

    $questionnaire = EvaluationType::query()
        ->where('code', 'PSI-02')
        ->firstOrFail()
        ->questionnaire()
        ->with('questions.options')
        ->firstOrFail();

    expect($questionnaire->questions)->toHaveCount(10)
        ->and($questionnaire->maxScore())->toBe(50)
        ->and($questionnaire->questions[0]->options->pluck('score')->all())->toBe([1, 2, 3, 4, 5])
        ->and($questionnaire->questions[1]->options->pluck('score')->all())->toBe([5, 4, 3, 2, 1]);
});

it('answers a questionnaire and scores the evaluation item', function () {
    $this->seed();

    $user = User::query()->where('email', 'admin@psico.test')->firstOrFail();
    $item = EvaluationItem::query()
        ->whereHas('type.questionnaire')
        ->with(['type.questionnaire.questions.options', 'answers'])
        ->firstOrFail();

    $this->actingAs($user);

    $answers = $item->type->questionnaire->questions
        ->mapWithKeys(fn ($question) => [
            $question->id => (string) $question->options->sortByDesc('score')->first()->id,
        ])
        ->all();

    Livewire::test('pages::evaluations.show', ['evaluation' => $item->evaluation])
        ->call('openQuestionnaire', $item->id)
        ->set('answers', $answers)
        ->call('saveQuestionnaire')
        ->assertHasNoErrors()
        ->set('psychologistNotes', 'Puntaje dentro del rango esperado. Se recomienda seguimiento.')
        ->call('savePsychologistEvaluation')
        ->assertHasNoErrors();

    $fresh = $item->fresh();
    $evaluation = $item->evaluation->fresh();

    expect($fresh->status)->toBe(EvaluationStatus::Completed)
        ->and((float) $fresh->score)->toBe((float) $item->type->questionnaire->maxScore())
        ->and($fresh->answers()->count())->toBe($item->type->questionnaire->questions->count())
        ->and((float) $evaluation->questionnaire_score)->toBe((float) $item->type->questionnaire->maxScore())
        ->and((float) $evaluation->questionnaire_max_score)->toBe((float) $item->type->questionnaire->maxScore())
        ->and($evaluation->psychologist_notes)->toBe('Puntaje dentro del rango esperado. Se recomienda seguimiento.')
        ->and($evaluation->psychologist_evaluated_at)->not->toBeNull();
});

it('sends valid questionnaire links to the worker email', function () {
    $this->seed();

    Mail::fake();

    $user = User::query()->where('email', 'admin@psico.test')->firstOrFail();
    $evaluation = Evaluation::query()
        ->whereHas('items.type.questionnaire')
        ->with(['items.type.questionnaire', 'worker'])
        ->firstOrFail();

    $this->actingAs($user);

    Livewire::test('pages::evaluations.show', ['evaluation' => $evaluation])
        ->call('sendQuestionnaireLinks')
        ->assertHasNoErrors();

    Mail::assertSent(QuestionnaireLinksMail::class, function (QuestionnaireLinksMail $mail) use ($evaluation) {
        return $mail->hasTo($evaluation->worker->email)
            && count($mail->links) > 0;
    });

    $links = QuestionnaireLink::query()
        ->whereIn('evaluation_item_id', $evaluation->items->pluck('id'))
        ->get();

    expect($links)->not->toBeEmpty()
        ->and($links->every(fn (QuestionnaireLink $link) => strlen($link->token) === 64))->toBeTrue()
        ->and($links->every(fn (QuestionnaireLink $link) => $link->expires_at->greaterThan(now()->addHours(23))))->toBeTrue()
        ->and($links->every(fn (QuestionnaireLink $link) => $link->sent_at !== null))->toBeTrue();
});

it('answers a questionnaire from its public link', function () {
    $this->seed();

    $item = EvaluationItem::query()
        ->whereHas('type.questionnaire')
        ->with(['type.questionnaire.questions.options', 'evaluation'])
        ->firstOrFail();

    $link = QuestionnaireLink::query()->create([
        'evaluation_item_id' => $item->id,
        'token' => Str::random(64),
        'expires_at' => now()->addDay(),
        'sent_at' => now(),
    ]);

    $answers = $item->type->questionnaire->questions
        ->mapWithKeys(fn ($question) => [
            $question->id => (string) $question->options->sortByDesc('score')->first()->id,
        ])
        ->all();

    $this->get('/cuestionario/'.$link->token)->assertOk();

    Livewire::test('pages::questionnaires.public', ['token' => $link->token])
        ->set('answers', $answers)
        ->call('submit')
        ->assertHasNoErrors();

    $fresh = $item->fresh();
    $evaluation = $item->evaluation->fresh();

    expect($link->fresh()->submitted_at)->not->toBeNull()
        ->and($fresh->status)->toBe(EvaluationStatus::Completed)
        ->and((float) $fresh->score)->toBe((float) $item->type->questionnaire->maxScore())
        ->and((float) $evaluation->questionnaire_score)->toBe((float) $item->type->questionnaire->maxScore());
});

it('rejects answers from an expired questionnaire link', function () {
    $this->seed();

    $item = EvaluationItem::query()
        ->whereHas('type.questionnaire')
        ->with(['type.questionnaire.questions.options', 'evaluation'])
        ->firstOrFail();

    $link = QuestionnaireLink::query()->create([
        'evaluation_item_id' => $item->id,
        'token' => Str::random(64),
        'expires_at' => now()->subMinute(),
        'sent_at' => now()->subDay(),
    ]);

    $answers = $item->type->questionnaire->questions
        ->mapWithKeys(fn ($question) => [
            $question->id => (string) $question->options->sortByDesc('score')->first()->id,
        ])
        ->all();

    $originalScore = $item->score;

    Livewire::test('pages::questionnaires.public', ['token' => $link->token])
        ->set('answers', $answers)
        ->call('submit');

    expect($link->fresh()->submitted_at)->toBeNull()
        ->and($item->fresh()->score)->toEqual($originalScore);
});

it('issues and renders a certificate for a completed and validated evaluation', function () {
    $this->seed();

    $user = User::query()->where('email', 'admin@psico.test')->firstOrFail();
    $evaluation = Evaluation::query()
        ->whereHas('items.type.questionnaire')
        ->with('items')
        ->firstOrFail();

    $evaluation->items()->update([
        'status' => EvaluationStatus::Completed,
        'score' => 80,
        'percentile' => 70,
        'result' => 'Dentro del perfil esperado.',
        'completed_at' => now(),
    ]);

    $evaluation->update([
        'status' => EvaluationStatus::Completed,
        'completed_at' => now(),
        'psychologist_notes' => 'Evaluación favorable. Se recomienda continuar con el seguimiento anual.',
        'psychologist_evaluated_at' => now(),
    ]);

    $this->actingAs($user);

    Livewire::test('pages::evaluations.show', ['evaluation' => $evaluation])
        ->call('generateCertificate')
        ->assertRedirect(route('evaluations.certificate', $evaluation));

    $evaluation->refresh();

    expect($evaluation->certificate_code)->toBe('CERT-'.$evaluation->code)
        ->and($evaluation->certificate_issued_at)->not->toBeNull();

    $this->get(route('evaluations.certificate', $evaluation))
        ->assertOk()
        ->assertSee('Certificado de Validación Psicológica')
        ->assertSee($evaluation->certificate_code)
        ->assertSee($evaluation->worker->fullName());
});

it('does not issue a certificate before psychologist validation', function () {
    $this->seed();

    $user = User::query()->where('email', 'admin@psico.test')->firstOrFail();
    $evaluation = Evaluation::query()
        ->whereHas('items.type.questionnaire')
        ->firstOrFail();

    $this->actingAs($user);

    Livewire::test('pages::evaluations.show', ['evaluation' => $evaluation])
        ->call('generateCertificate');

    expect($evaluation->fresh()->certificate_code)->toBeNull();
});

it('stores the psychologist profile with a signature image', function () {
    $this->seed();
    Storage::fake('public');

    $user = User::query()->where('email', 'admin@psico.test')->firstOrFail();

    $this->actingAs($user);

    Livewire::test('pages::settings.psychologist')
        ->set('name', 'Dra. María González Pérez')
        ->set('professional_title', 'Psicóloga clínica')
        ->set('license_number', '123456')
        ->set('email', 'maria.gonzalez@psico.test')
        ->set('phone', '+56 9 1234 5678')
        ->set('institution', 'Centro de Evaluación Psicológica')
        ->set('signature', UploadedFile::fake()->image('firma.png'))
        ->call('save')
        ->assertHasNoErrors();

    $profile = PsychologistProfile::current();

    expect($profile)->not->toBeNull()
        ->and($profile->name)->toBe('Dra. María González Pérez')
        ->and($profile->professional_title)->toBe('Psicóloga clínica')
        ->and($profile->license_number)->toBe('123456')
        ->and($profile->signature_path)->not->toBeNull();

    Storage::disk('public')->assertExists($profile->signature_path);

    $path = $profile->signature_path;

    Livewire::test('pages::settings.psychologist')
        ->call('removeSignature')
        ->assertHasNoErrors();

    expect($profile->fresh()->signature_path)->toBeNull();
    Storage::disk('public')->assertMissing($path);
});

it('renders the psychologist data and signature on the certificate', function () {
    $this->seed();
    Storage::fake('public');

    $user = User::query()->where('email', 'admin@psico.test')->firstOrFail();
    $evaluation = Evaluation::query()
        ->whereHas('items.type.questionnaire')
        ->with('items')
        ->firstOrFail();

    $evaluation->items()->update([
        'status' => EvaluationStatus::Completed,
        'score' => 80,
        'percentile' => 70,
        'result' => 'Dentro del perfil esperado.',
        'completed_at' => now(),
    ]);

    $evaluation->update([
        'status' => EvaluationStatus::Completed,
        'completed_at' => now(),
        'psychologist_notes' => 'Evaluación favorable.',
        'psychologist_evaluated_at' => now(),
        'certificate_code' => null,
        'certificate_issued_at' => null,
        'certificate_signer' => null,
    ]);

    $profile = PsychologistProfile::query()->create([
        'name' => 'Dra. María González Pérez',
        'professional_title' => 'Psicóloga clínica',
        'license_number' => '123456',
        'email' => 'maria.gonzalez@psico.test',
        'phone' => '+56 9 1234 5678',
        'institution' => 'Centro de Evaluación Psicológica',
        'signature_path' => 'signatures/firma.png',
    ]);

    Storage::disk('public')->put($profile->signature_path, 'fake-image');

    $this->actingAs($user);

    $evaluation->unsetRelation('items');
    $evaluation->issueCertificate();

    $signer = $evaluation->fresh()->certificate_signer;

    expect($signer)
        ->toMatchArray([
            'name' => 'Dra. María González Pérez',
            'professional_title' => 'Psicóloga clínica',
            'license_number' => '123456',
        ])
        ->and($signer['signature_path'])->toStartWith('certificate-signatures/');

    Storage::disk('public')->assertExists($signer['signature_path']);

    $this->get(route('evaluations.certificate', $evaluation))
        ->assertOk()
        ->assertSee('Dra. María González Pérez')
        ->assertSee('Psicóloga clínica')
        ->assertSee('Reg. 123456')
        ->assertSee('Centro de Evaluación Psicológica')
        ->assertSee('maria.gonzalez@psico.test')
        ->assertSee('certificate-signatures/');

    $profile->update(['name' => 'Otro Psicólogo']);

    $this->get(route('evaluations.certificate', $evaluation))
        ->assertOk()
        ->assertSee('Dra. María González Pérez')
        ->assertDontSee('Otro Psicólogo');
});
