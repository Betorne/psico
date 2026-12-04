<?php

use App\Enums\AnswerMode;
use App\Models\EvaluationItem;
use App\Models\EvaluationType;
use App\Models\Questionnaire;
use App\Models\QuestionnaireLink;
use App\Models\User;
use App\Support\AnswerHandler;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;

function psicoAnswerModeItem(string $mode, array $config, array $options): array
{
    $item = EvaluationItem::query()
        ->whereHas('type', fn ($query) => $query->where('code', 'PSI-03'))
        ->with(['type.questionnaire', 'evaluation'])
        ->firstOrFail();

    $questionnaire = $item->type->questionnaire;
    $questionnaire->questions()->delete();

    $question = $questionnaire->questions()->create([
        'text' => 'Pregunta de prueba',
        'position' => 0,
        'answer_mode' => $mode,
        'config' => $config,
    ]);

    foreach ($options as $position => $option) {
        $question->options()->create([
            'label' => $option['label'],
            'score' => $option['score'] ?? 0,
            'is_correct' => $option['is_correct'] ?? false,
            'position' => $position,
        ]);
    }

    return [
        $item->fresh(['type.questionnaire.questions.options', 'evaluation']),
        $question->fresh('options'),
    ];
}

function psicoAnswerModeLink(EvaluationItem $item): QuestionnaireLink
{
    return QuestionnaireLink::query()->create([
        'evaluation_item_id' => $item->id,
        'token' => Str::random(64),
        'expires_at' => now()->addDay(),
        'sent_at' => now(),
    ]);
}

it('defines exactly the seven required answer modes', function () {
    expect(array_column(AnswerMode::cases(), 'value'))->toBe([
        'single',
        'image',
        'multiple',
        'ordering',
        'color_ranking',
        'scale',
        'text',
    ])->and(AnswerMode::options())->toHaveCount(7);
});

it('saves per-question answer modes and configuration', function () {
    $this->seed();

    $user = User::query()->where('email', 'admin@psico.test')->firstOrFail();
    $type = EvaluationType::query()->where('code', 'PSI-01')->firstOrFail();

    $this->actingAs($user);

    Livewire::test('pages::evaluation-types.questionnaire', ['evaluationType' => $type])
        ->set('form.title', 'Cuestionario de modos')
        ->set('questions', [
            [
                'id' => null,
                'text' => 'Elige una opción',
                'answer_mode' => 'single',
                'config' => ['shuffle' => true],
                'options' => [
                    ['id' => null, 'label' => 'A', 'score' => 1, 'is_correct' => true],
                    ['id' => null, 'label' => 'B', 'score' => 0, 'is_correct' => false],
                ],
            ],
            [
                'id' => null,
                'text' => 'Ordena los colores',
                'answer_mode' => 'color_ranking',
                'config' => ['rounds' => 2, 'shuffle' => true],
                'options' => [
                    ['id' => null, 'label' => 'Rojo', 'score' => 0, 'is_correct' => false],
                    ['id' => null, 'label' => 'Azul', 'score' => 0, 'is_correct' => false],
                ],
            ],
        ])
        ->call('save')
        ->assertHasNoErrors();

    $questionnaire = Questionnaire::query()
        ->where('evaluation_type_id', $type->id)
        ->with('questions.options')
        ->firstOrFail();

    expect($questionnaire->questions)->toHaveCount(2)
        ->and($questionnaire->questions[0]->answer_mode)->toBe(AnswerMode::Single)
        ->and($questionnaire->questions[0]->config)->toMatchArray(['shuffle' => true])
        ->and($questionnaire->questions[0]->options->first()->is_correct)->toBeTrue()
        ->and($questionnaire->questions[1]->answer_mode)->toBe(AnswerMode::ColorRanking)
        ->and($questionnaire->questions[1]->config['rounds'])->toBe(2);
});

it('stores a single answer as an ordered json list', function () {
    $this->seed();

    [$item, $question] = psicoAnswerModeItem('single', ['shuffle' => false], [
        ['label' => 'A', 'score' => 2, 'is_correct' => true],
        ['label' => 'B', 'score' => 5],
    ]);

    $link = psicoAnswerModeLink($item);
    $option = $question->options->firstWhere('is_correct', true);

    Livewire::test('pages::questionnaires.public', ['token' => $link->token])
        ->set("answers.{$question->id}", (string) $option->id)
        ->call('submit')
        ->assertHasNoErrors();

    $answer = $item->answers()->firstOrFail();

    expect($answer->answer)->toBe([$option->id])
        ->and($answer->score)->toBe(2)
        ->and((float) $item->fresh()->score)->toBe(2.0)
        ->and($link->fresh()->submitted_at)->not->toBeNull();
});

it('validates multiple selections and stores them in option order', function () {
    $this->seed();

    [$item, $question] = psicoAnswerModeItem('multiple', ['min' => 2, 'max' => 2, 'shuffle' => false], [
        ['label' => 'A', 'score' => 1],
        ['label' => 'B', 'score' => 2],
        ['label' => 'C', 'score' => 3],
    ]);

    $link = psicoAnswerModeLink($item);
    $ids = $question->options->pluck('id')->all();

    Livewire::test('pages::questionnaires.public', ['token' => $link->token])
        ->set("answers.{$question->id}", [(string) $ids[0], (string) $ids[0]])
        ->call('submit')
        ->assertHasErrors();

    Livewire::test('pages::questionnaires.public', ['token' => $link->token])
        ->set("answers.{$question->id}", [(string) $ids[2], (string) $ids[0]])
        ->call('submit')
        ->assertHasNoErrors();

    $answer = $item->answers()->firstOrFail();

    expect($answer->answer)->toBe([$ids[0], $ids[2]])
        ->and($answer->score)->toBe(4);
});

it('requires every option exactly once when ordering', function () {
    $this->seed();

    [$item, $question] = psicoAnswerModeItem('ordering', ['shuffle' => false], [
        ['label' => 'Primero'],
        ['label' => 'Segundo'],
        ['label' => 'Tercero'],
    ]);

    $link = psicoAnswerModeLink($item);
    $ids = $question->options->pluck('id')->all();

    Livewire::test('pages::questionnaires.public', ['token' => $link->token])
        ->set("answers.{$question->id}", [(string) $ids[0]])
        ->call('submit')
        ->assertHasErrors();

    Livewire::test('pages::questionnaires.public', ['token' => $link->token])
        ->set("answers.{$question->id}", [$ids[2], $ids[0], $ids[1]])
        ->call('submit')
        ->assertHasNoErrors();

    $answer = $item->answers()->firstOrFail();

    expect($answer->answer)->toBe([$ids[2], $ids[0], $ids[1]])
        ->and($answer->score)->toBe(0)
        ->and($item->fresh()->score)->toBeNull();
});

it('stores color ranking rounds as ordered json', function () {
    $this->seed();

    [$item, $question] = psicoAnswerModeItem('color_ranking', ['rounds' => 2, 'shuffle' => false], [
        ['label' => 'Rojo'],
        ['label' => 'Azul'],
        ['label' => 'Verde'],
    ]);

    $link = psicoAnswerModeLink($item);
    $ids = $question->options->pluck('id')->all();

    Livewire::test('pages::questionnaires.public', ['token' => $link->token])
        ->set("answers.{$question->id}", [1 => [$ids[0], $ids[1], $ids[2]]])
        ->call('submit')
        ->assertHasErrors();

    Livewire::test('pages::questionnaires.public', ['token' => $link->token])
        ->set("answers.{$question->id}", [
            1 => [$ids[2], $ids[0], $ids[1]],
            2 => [$ids[1], $ids[2], $ids[0]],
        ])
        ->call('confirmColorRound', $question->id, 1, 2)
        ->call('confirmColorRound', $question->id, 2, 2)
        ->call('submit')
        ->assertHasNoErrors();

    $answer = $item->answers()->firstOrFail();

    expect($answer->answer)->toBe([
        ['round' => 1, 'order' => [$ids[2], $ids[0], $ids[1]]],
        ['round' => 2, 'order' => [$ids[1], $ids[2], $ids[0]]],
    ])->and($item->fresh()->score)->toBeNull();
});

it('applies reverse scoring to scale answers', function () {
    $this->seed();

    [$item, $question] = psicoAnswerModeItem('scale', [
        'min' => 1,
        'max' => 5,
        'scale' => 5,
        'reverse' => true,
    ], []);

    $link = psicoAnswerModeLink($item);

    Livewire::test('pages::questionnaires.public', ['token' => $link->token])
        ->set("answers.{$question->id}", 2.5)
        ->call('submit')
        ->assertHasErrors();

    Livewire::test('pages::questionnaires.public', ['token' => $link->token])
        ->set("answers.{$question->id}", 5)
        ->call('submit')
        ->assertHasNoErrors();

    $answer = $item->answers()->firstOrFail();

    expect($answer->answer)->toBe([5])
        ->and($answer->score)->toBe(1)
        ->and((float) $item->fresh()->score)->toBe(1.0);
});

it('stores a text response in full', function () {
    $this->seed();

    [$item, $question] = psicoAnswerModeItem('text', ['min' => 5, 'max' => 200], []);

    $link = psicoAnswerModeLink($item);
    $text = 'Me siento bien en mi trabajo y con mi equipo.';

    Livewire::test('pages::questionnaires.public', ['token' => $link->token])
        ->set("answers.{$question->id}", 'ok')
        ->call('submit')
        ->assertHasErrors();

    Livewire::test('pages::questionnaires.public', ['token' => $link->token])
        ->set("answers.{$question->id}", $text)
        ->call('submit')
        ->assertHasNoErrors();

    $answer = $item->answers()->firstOrFail();

    expect($answer->answer)->toBe([$text])
        ->and($answer->score)->toBe(0)
        ->and($item->fresh()->score)->toBeNull();
});

it('rejects answers that do not belong to the linked questionnaire', function () {
    $this->seed();

    [$item, $question] = psicoAnswerModeItem('single', ['shuffle' => false], [
        ['label' => 'A', 'score' => 1],
        ['label' => 'B', 'score' => 2],
    ]);

    $link = psicoAnswerModeLink($item);

    $otherType = EvaluationType::query()->where('code', 'PSI-02')->firstOrFail();
    $otherQuestionnaire = $otherType->questionnaire;
    $otherQuestionnaire->questions()->delete();
    $otherQuestion = $otherQuestionnaire->questions()->create([
        'text' => 'Pregunta de otra evaluación',
        'position' => 0,
        'answer_mode' => 'single',
        'config' => ['shuffle' => false],
    ]);
    $otherOption = $otherQuestion->options()->create([
        'label' => 'Opción ajena',
        'score' => 1,
        'position' => 0,
    ]);

    Livewire::test('pages::questionnaires.public', ['token' => $link->token])
        ->set("answers.{$question->id}", (string) $question->options->first()->id)
        ->set("answers.{$otherQuestion->id}", (string) $otherOption->id)
        ->call('submit')
        ->assertHasErrors('answers');

    expect($item->fresh()->answers()->count())->toBe(0)
        ->and($link->fresh()->submitted_at)->toBeNull();
});

it('does not allow a submitted questionnaire to be answered again', function () {
    $this->seed();

    [$item, $question] = psicoAnswerModeItem('single', ['shuffle' => false], [
        ['label' => 'A', 'score' => 1],
        ['label' => 'B', 'score' => 2],
    ]);

    $link = psicoAnswerModeLink($item);
    $firstOption = $question->options->first();
    $secondOption = $question->options->last();

    Livewire::test('pages::questionnaires.public', ['token' => $link->token])
        ->set("answers.{$question->id}", (string) $firstOption->id)
        ->call('submit')
        ->assertHasNoErrors();

    $original = $item->answers()->firstOrFail()->answer;

    Livewire::test('pages::questionnaires.public', ['token' => $link->token])
        ->set("answers.{$question->id}", (string) $secondOption->id)
        ->call('submit');

    expect($item->fresh()->answers()->firstOrFail()->answer)->toBe($original)
        ->and($item->fresh()->answers()->count())->toBe(1);
});

it('does not expose scores or correct answers in the public questionnaire', function () {
    $this->seed();

    [$item] = psicoAnswerModeItem('single', ['shuffle' => false], [
        ['label' => 'Opción visible', 'score' => 987654, 'is_correct' => true],
        ['label' => 'Otra opción', 'score' => 1],
    ]);

    $link = psicoAnswerModeLink($item);

    $this->get('/cuestionario/'.$link->token)
        ->assertOk()
        ->assertSee('Opción visible')
        ->assertDontSee('987654')
        ->assertDontSee('is_correct');
});

it('shuffles options on the server deterministically', function () {
    $this->seed();

    [, $question] = psicoAnswerModeItem('single', ['shuffle' => true], [
        ['label' => 'A'],
        ['label' => 'B'],
        ['label' => 'C'],
        ['label' => 'D'],
    ]);

    $original = $question->options->pluck('id')->all();
    $first = AnswerHandler::orderedOptions($question, 'seed-1')->pluck('id')->all();
    $second = AnswerHandler::orderedOptions($question->fresh('options'), 'seed-1')->pluck('id')->all();

    $orders = collect(range(1, 5))
        ->map(fn (int $seed) => AnswerHandler::orderedOptions($question, 'seed-'.$seed)->pluck('id')->all());

    expect($first)->toBe($second)
        ->and(collect($first)->sort()->values()->all())->toBe(collect($original)->sort()->values()->all())
        ->and($orders->contains(fn (array $order) => $order !== $original))->toBeTrue();
});

it('renders every answer mode in the public questionnaire and its review', function () {
    $this->seed();

    $item = EvaluationItem::query()
        ->whereHas('type', fn ($query) => $query->where('code', 'PSI-03'))
        ->with(['type.questionnaire', 'evaluation'])
        ->firstOrFail();

    $questionnaire = $item->type->questionnaire;
    $questionnaire->questions()->delete();

    $modes = [
        ['mode' => 'single', 'config' => ['shuffle' => false], 'options' => [['label' => 'Uno', 'score' => 1], ['label' => 'Dos', 'score' => 2]]],
        ['mode' => 'image', 'config' => ['shuffle' => false], 'options' => [['label' => 'Foto A', 'score' => 1], ['label' => 'Foto B', 'score' => 2]]],
        ['mode' => 'multiple', 'config' => ['min' => 1, 'max' => 2, 'shuffle' => false], 'options' => [['label' => 'Tres', 'score' => 1], ['label' => 'Cuatro', 'score' => 2]]],
        ['mode' => 'ordering', 'config' => ['shuffle' => false], 'options' => [['label' => 'Cinco'], ['label' => 'Seis']]],
        ['mode' => 'color_ranking', 'config' => ['rounds' => 2, 'shuffle' => false], 'options' => [['label' => 'Rojo'], ['label' => 'Azul']]],
        ['mode' => 'scale', 'config' => ['min' => 1, 'max' => 5, 'scale' => 5, 'reverse' => false], 'options' => []],
        ['mode' => 'text', 'config' => ['min' => 0, 'max' => 100], 'options' => []],
    ];

    foreach ($modes as $position => $data) {
        $question = $questionnaire->questions()->create([
            'text' => 'Pregunta '.$data['mode'],
            'position' => $position,
            'answer_mode' => $data['mode'],
            'config' => $data['config'],
        ]);

        foreach ($data['options'] as $optionPosition => $option) {
            $question->options()->create([
                'label' => $option['label'],
                'score' => $option['score'] ?? 0,
                'position' => $optionPosition,
            ]);
        }
    }

    $link = psicoAnswerModeLink($item);

    $this->get('/cuestionario/'.$link->token)
        ->assertOk()
        ->assertSee('Selección única')
        ->assertSee('Selección de imagen')
        ->assertSee('Selección múltiple')
        ->assertSee('Ordenamiento')
        ->assertSee('Ranking de colores')
        ->assertSee('Escala numérica')
        ->assertSee('Respuesta de texto');

    $answers = [];

    foreach ($questionnaire->fresh('questions.options')->questions as $question) {
        $ids = $question->options->pluck('id')->all();

        $answers[$question->id] = match ($question->mode()) {
            AnswerMode::Single, AnswerMode::Image => (string) $ids[0],
            AnswerMode::Multiple => [$ids[0], $ids[1]],
            AnswerMode::Ordering => $ids,
            AnswerMode::ColorRanking => [1 => $ids, 2 => array_reverse($ids)],
            AnswerMode::Scale => 3,
            AnswerMode::Text => 'Mi respuesta libre',
        };
    }

    $component = Livewire::test('pages::questionnaires.public', ['token' => $link->token])
        ->set('answers', $answers);

    foreach ($questionnaire->fresh('questions.options')->questions->filter(fn ($question) => $question->mode() === AnswerMode::ColorRanking) as $colorQuestion) {
        $rounds = max(1, (int) ($colorQuestion->resolvedConfig()['rounds'] ?? 2));

        for ($round = 1; $round <= $rounds; $round++) {
            $component->call('confirmColorRound', $colorQuestion->id, $round, $rounds);
        }
    }

    $component->call('submit')->assertHasNoErrors();

    $user = User::query()->where('email', 'admin@psico.test')->firstOrFail();

    $this->actingAs($user);

    Livewire::test('pages::evaluations.show', ['evaluation' => $item->evaluation])
        ->call('openQuestionnaire', $item->id)
        ->assertSee('Selección única')
        ->assertSee('Selección de imagen')
        ->assertSee('Selección múltiple')
        ->assertSee('Ordenamiento')
        ->assertSee('Ranking de colores')
        ->assertSee('Escala numérica')
        ->assertSee('Mi respuesta libre');
});

it('stores an image answer and shows the question and option images', function () {
    Storage::fake('public');
    $this->seed();

    [$item, $question] = psicoAnswerModeItem('image', ['shuffle' => false], [
        ['label' => 'Foto correcta', 'score' => 3, 'is_correct' => true],
        ['label' => 'Otra foto', 'score' => 0],
    ]);

    // Guardamos imágenes de enunciado y opción.
    $question->update(['image_path' => 'question-images/enunciado.png']);
    $question->options->first()->update(['image_path' => 'question-option-images/correcta.png']);
    Storage::disk('public')->put('question-images/enunciado.png', 'fake-image');
    Storage::disk('public')->put('question-option-images/correcta.png', 'fake-image');

    $question = $question->fresh('options');
    $link = psicoAnswerModeLink($item);
    $option = $question->options->firstWhere('is_correct', true);

    // No filtrar puntaje ni respuesta correcta a la página pública.
    $this->get('/cuestionario/'.$link->token)
        ->assertOk()
        ->assertSee('storage/question-images/enunciado.png')
        ->assertSee('storage/question-option-images/correcta.png')
        ->assertSee('Foto correcta')
        ->assertDontSee('987654')
        ->assertDontSee('is_correct');

    Livewire::test('pages::questionnaires.public', ['token' => $link->token])
        ->set("answers.{$question->id}", (string) $option->id)
        ->call('submit')
        ->assertHasNoErrors();

    $answer = $item->answers()->firstOrFail();

    expect($answer->answer)->toBe([$option->id])
        ->and($answer->score)->toBe(3)
        ->and((float) $item->fresh()->score)->toBe(3.0);
});

it('saves question statement images and image-mode options in the builder', function () {
    Storage::fake('public');
    $this->seed();

    $user = User::query()->where('email', 'admin@psico.test')->firstOrFail();
    $type = EvaluationType::query()->where('code', 'PSI-01')->firstOrFail();

    $this->actingAs($user);

    Livewire::test('pages::evaluation-types.questionnaire', ['evaluationType' => $type])
        ->set('form.title', 'Cuestionario con imágenes')
        ->set('questions', [
            [
                'id' => null,
                'text' => 'Selecciona la imagen correspondiente',
                'answer_mode' => 'image',
                'config' => ['shuffle' => false],
                'image_path' => null,
                'image' => null,
                'remove_image' => false,
                'options' => [
                    ['id' => null, 'label' => 'A', 'score' => 1, 'is_correct' => true, 'color' => null, 'image_path' => null, 'image' => null, 'remove_image' => false],
                    ['id' => null, 'label' => 'B', 'score' => 0, 'is_correct' => false, 'color' => null, 'image_path' => null, 'image' => null, 'remove_image' => false],
                ],
            ],
        ])
        ->set('questions.0.image', UploadedFile::fake()->image('enunciado.png'))
        ->set('questions.0.options.0.image', UploadedFile::fake()->image('a.png'))
        ->set('questions.0.options.1.image', UploadedFile::fake()->image('b.png'))
        ->call('save')
        ->assertHasNoErrors();

    $questionnaire = Questionnaire::query()
        ->where('evaluation_type_id', $type->id)
        ->with('questions.options')
        ->firstOrFail();

    $question = $questionnaire->questions->first();
    $optionImages = $question->options->pluck('image_path')->all();

    expect($question->answer_mode)->toBe(AnswerMode::Image)
        ->and($question->image_path)->not->toBeNull()
        ->and($optionImages[0])->not->toBeNull()
        ->and($optionImages[1])->not->toBeNull();

    Storage::disk('public')->assertExists($question->image_path);
    Storage::disk('public')->assertExists($optionImages[0]);
    Storage::disk('public')->assertExists($optionImages[1]);
});

it('requires an image for every option in image mode', function () {
    Storage::fake('public');
    $this->seed();

    $user = User::query()->where('email', 'admin@psico.test')->firstOrFail();
    $type = EvaluationType::query()->where('code', 'PSI-01')->firstOrFail();

    $this->actingAs($user);

    Livewire::test('pages::evaluation-types.questionnaire', ['evaluationType' => $type])
        ->set('form.title', 'Cuestionario con imágenes')
        ->set('questions', [
            [
                'id' => null,
                'text' => 'Selecciona la imagen',
                'answer_mode' => 'image',
                'config' => ['shuffle' => false],
                'image_path' => null,
                'image' => null,
                'remove_image' => false,
                'options' => [
                    ['id' => null, 'label' => 'A', 'score' => 1, 'is_correct' => true, 'color' => null, 'image_path' => null, 'image' => null, 'remove_image' => false],
                    ['id' => null, 'label' => 'B', 'score' => 0, 'is_correct' => false, 'color' => null, 'image_path' => null, 'image' => null, 'remove_image' => false],
                ],
            ],
        ])
        ->call('save')
        ->assertHasErrors();
});

it('shows color ranking rounds separately, shuffled, confirming one at a time', function () {
    $this->seed();

    [$item, $question] = psicoAnswerModeItem('color_ranking', ['rounds' => 2, 'shuffle' => true], [
        ['label' => 'Rojo', 'color' => '#ef4444'],
        ['label' => 'Azul', 'color' => '#3b82f6'],
        ['label' => 'Verde', 'color' => '#22c55e'],
    ]);

    $link = psicoAnswerModeLink($item);
    $ids = $question->options->pluck('id')->all();

    $component = Livewire::test('pages::questionnaires.public', ['token' => $link->token]);

    // Primera ronda visible; la segunda no.
    $component->assertSee('Ronda 1 de 2')
        ->assertDontSee('Ronda 2 de 2')
        ->assertSee('Confirmar ronda 1')
        ->assertDontSee('Finalizar ranking');

    // No se puede enviar antes de completar todas las rondas.
    $component->call('submit')->assertHasErrors('answers');

    // Confirmar la primera ronda muestra la segunda con los mismos colores desordenados.
    $component->call('confirmColorRound', $question->id, 1, 2)
        ->assertDontSee('Ronda 1 de 2')
        ->assertSee('Ronda 2 de 2')
        ->assertSee('Finalizar ranking')
        ->assertSee('Rojo')
        ->assertSee('Azul')
        ->assertSee('Verde');

    $component->call('confirmColorRound', $question->id, 2, 2)
        ->assertSee('Ranking de colores completado.');

    $component->call('submit')->assertHasNoErrors();

    $answer = $item->answers()->firstOrFail();
    expect($answer->answer)->toHaveCount(2)
        ->and($answer->answer[0]['round'])->toBe(1)
        ->and($answer->answer[1]['round'])->toBe(2)
        ->and($answer->answer[1]['order'])->toEqualCanonicalizing($ids);
});
