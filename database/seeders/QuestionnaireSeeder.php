<?php

namespace Database\Seeders;

use App\Enums\AnswerMode;
use App\Enums\EvaluationStatus;
use App\Models\EvaluationType;
use App\Models\Question;
use Illuminate\Database\Seeder;

class QuestionnaireSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedBeck();
        $this->seedPersonality();
    }

    private function seedBeck(): void
    {
        $type = EvaluationType::query()->where('code', 'PSI-03')->first();

        if (! $type) {
            return;
        }

        $questionnaire = $type->questionnaire()->updateOrCreate([], [
            'title' => 'Inventario de Depresión de Beck (BDI-II)',
            'instructions' => 'Lea cada grupo de afirmaciones y elija la que mejor describa cómo se ha sentido durante las últimas dos semanas, incluyendo el día de hoy.',
            'is_active' => true,
        ]);

        $this->syncAnswerModes($questionnaire);

        if ($questionnaire->questions()->count() === count($this->items())) {
            $this->refreshEvaluationTotals($type);

            return;
        }

        $questionnaire->questions()->delete();

        foreach ($this->items() as $position => $item) {
            $question = $questionnaire->questions()->create([
                'text' => $item['text'],
                'position' => $position,
                'answer_mode' => AnswerMode::Single->value,
                'config' => ['shuffle' => false],
            ]);

            foreach ($item['options'] as $score => $label) {
                $question->options()->create([
                    'label' => $label,
                    'score' => $score,
                    'position' => $score,
                ]);
            }
        }

        $this->refreshEvaluationTotals($type);
    }

    private function seedPersonality(): void
    {
        $type = EvaluationType::query()->where('code', 'PSI-02')->first();

        if (! $type) {
            return;
        }

        $items = $this->personalityItems();

        $questionnaire = $type->questionnaire()->updateOrCreate([], [
            'title' => 'Test de Personalidad 16PF',
            'instructions' => 'Cómo responder: puntúa cada afirmación de 1 a 5. 1 = Totalmente en desacuerdo · 2 = En desacuerdo · 3 = Neutral · 4 = De acuerdo · 5 = Totalmente de acuerdo.',
            'is_active' => true,
        ]);

        $this->syncAnswerModes($questionnaire);

        if ($questionnaire->questions()->count() === count($items)) {
            $this->refreshEvaluationTotals($type);

            return;
        }

        $questionnaire->questions()->delete();

        $type->items()->get()->each(function ($item) {
            $item->update([
                'status' => EvaluationStatus::Pending,
                'score' => null,
                'percentile' => null,
                'result' => null,
                'completed_at' => null,
            ]);

            $item->questionnaireLink()->delete();
        });

        $labels = [
            'Totalmente en desacuerdo',
            'En desacuerdo',
            'Neutral',
            'De acuerdo',
            'Totalmente de acuerdo',
        ];

        foreach ($items as $position => $item) {
            $question = $questionnaire->questions()->create([
                'text' => $item['text'],
                'position' => $position,
                'answer_mode' => AnswerMode::Single->value,
                'config' => ['shuffle' => false],
            ]);

            $scores = $item['reversed'] ? [5, 4, 3, 2, 1] : [1, 2, 3, 4, 5];

            foreach ($labels as $index => $label) {
                $question->options()->create([
                    'label' => $label,
                    'score' => $scores[$index],
                    'position' => $index,
                ]);
            }
        }

        $this->refreshEvaluationTotals($type);
    }

    private function syncAnswerModes($questionnaire): void
    {
        $questionnaire->questions()->get()->each(function (Question $question) {
            if ($question->config !== null) {
                return;
            }

            $question->update([
                'answer_mode' => AnswerMode::Single->value,
                'config' => ['shuffle' => false],
            ]);
        });
    }

    private function refreshEvaluationTotals(EvaluationType $type): void
    {
        $type->items()->with('evaluation')->get()->each(
            fn ($item) => $item->evaluation?->refreshQuestionnaireTotals(),
        );
    }

    /**
     * @return array<int, array{text: string, options: array<int, string>}>
     */
    private function items(): array
    {
        return [
            [
                'text' => 'Tristeza',
                'options' => [
                    'No me siento triste.',
                    'Me siento triste gran parte del tiempo.',
                    'Me siento triste todo el tiempo.',
                    'Me siento tan triste o infeliz que no puedo soportarlo.',
                ],
            ],
            [
                'text' => 'Pesimismo',
                'options' => [
                    'No estoy desanimado respecto al futuro.',
                    'Me siento más desanimado respecto al futuro que antes.',
                    'No espero que las cosas mejoren.',
                    'Siento que el futuro es desesperanzador y que las cosas no van a mejorar.',
                ],
            ],
            [
                'text' => 'Fracaso',
                'options' => [
                    'No me siento como un fracasado.',
                    'He fracasado más de lo normal.',
                    'Cuando miro atrás, veo muchos fracasos.',
                    'Siento que como persona soy un fracaso total.',
                ],
            ],
            [
                'text' => 'Pérdida de placer',
                'options' => [
                    'Siento el mismo placer que antes.',
                    'Disfruto menos de las cosas que antes.',
                    'Disfruto muy poco de las cosas.',
                    'No puedo disfrutar de nada.',
                ],
            ],
            [
                'text' => 'Sentimientos de culpa',
                'options' => [
                    'No me siento especialmente culpable.',
                    'Me siento culpable por muchas cosas.',
                    'Me siento culpable la mayor parte del tiempo.',
                    'Me siento culpable todo el tiempo.',
                ],
            ],
            [
                'text' => 'Sentimientos de castigo',
                'options' => [
                    'No siento que esté siendo castigado.',
                    'Siento que puedo ser castigado.',
                    'Espero ser castigado.',
                    'Siento que estoy siendo castigado.',
                ],
            ],
            [
                'text' => 'Disgusto hacia sí mismo',
                'options' => [
                    'Siento lo mismo que antes sobre mí mismo.',
                    'He perdido confianza en mí mismo.',
                    'Estoy decepcionado de mí mismo.',
                    'No me gusto.',
                ],
            ],
            [
                'text' => 'Autocrítica',
                'options' => [
                    'No me critico ni me culpo más que antes.',
                    'Soy más crítico conmigo que antes.',
                    'Me critico por todos mis errores.',
                    'Me culpo por todo lo malo que pasa.',
                ],
            ],
            [
                'text' => 'Pensamientos de suicidio',
                'options' => [
                    'No tengo pensamientos de suicidio.',
                    'Tengo pensamientos de suicidio, pero no los llevaría a cabo.',
                    'Me gustaría suicidarme.',
                    'Me suicidaría si tuviera la oportunidad.',
                ],
            ],
            [
                'text' => 'Llanto',
                'options' => [
                    'No lloro más que antes.',
                    'Lloro más que antes.',
                    'Lloro por cualquier cosa.',
                    'Me dan ganas de llorar, pero no puedo.',
                ],
            ],
            [
                'text' => 'Agitación',
                'options' => [
                    'No estoy más inquieto o tenso que antes.',
                    'Me siento más inquieto o tenso que antes.',
                    'Estoy tan inquieto que me cuesta quedarme quieto.',
                    'Estoy tan inquieto que tengo que moverme constantemente.',
                ],
            ],
            [
                'text' => 'Pérdida de interés',
                'options' => [
                    'No he perdido interés en otras personas o actividades.',
                    'Estoy menos interesado en otras personas o actividades.',
                    'He perdido la mayor parte de mi interés.',
                    'Me cuesta interesarme por cualquier cosa.',
                ],
            ],
            [
                'text' => 'Indecisión',
                'options' => [
                    'Tomo decisiones tan bien como antes.',
                    'Me cuesta más tomar decisiones que antes.',
                    'Tengo más dificultades para tomar decisiones.',
                    'No puedo tomar decisiones.',
                ],
            ],
            [
                'text' => 'Inutilidad',
                'options' => [
                    'No siento que no valgo.',
                    'Siento que valgo menos que antes.',
                    'Me siento inútil.',
                    'Siento que no valgo absolutamente nada.',
                ],
            ],
            [
                'text' => 'Pérdida de energía',
                'options' => [
                    'Tengo tanta energía como antes.',
                    'Tengo menos energía que antes.',
                    'No tengo suficiente energía para hacer muchas cosas.',
                    'No tengo energía para hacer nada.',
                ],
            ],
            [
                'text' => 'Cambios en el sueño',
                'options' => [
                    'Duermo tan bien como antes.',
                    'Duermo un poco menos o más que antes.',
                    'Duermo mucho menos o más que antes.',
                    'Me despierto varias horas antes y no puedo volver a dormir, o duermo casi todo el día.',
                ],
            ],
            [
                'text' => 'Irritabilidad',
                'options' => [
                    'No estoy más irritable que antes.',
                    'Estoy más irritable que antes.',
                    'Estoy mucho más irritable que antes.',
                    'Estoy irritable todo el tiempo.',
                ],
            ],
            [
                'text' => 'Cambios en el apetito',
                'options' => [
                    'No noto cambios en mi apetito.',
                    'Como un poco menos o más que antes.',
                    'Como mucho menos o más que antes.',
                    'No tengo nada de apetito o como demasiado.',
                ],
            ],
            [
                'text' => 'Dificultad de concentración',
                'options' => [
                    'Me concentro tan bien como antes.',
                    'Me cuesta más concentrarme que antes.',
                    'Me cuesta mucho concentrarme.',
                    'No puedo concentrarme en nada.',
                ],
            ],
            [
                'text' => 'Cansancio',
                'options' => [
                    'No me siento más cansado que antes.',
                    'Me canso más que antes.',
                    'Me canso con casi cualquier cosa.',
                    'Estoy demasiado cansado para hacer nada.',
                ],
            ],
            [
                'text' => 'Pérdida de interés en el sexo',
                'options' => [
                    'No he notado cambios en mi interés sexual.',
                    'Estoy menos interesado en el sexo que antes.',
                    'Estoy mucho menos interesado en el sexo.',
                    'He perdido totalmente el interés sexual.',
                ],
            ],
        ];
    }

    /**
     * @return array<int, array{text: string, reversed: bool}>
     */
    private function personalityItems(): array
    {
        return [
            ['text' => 'Me siento cómodo conversando con gente que recién conozco.', 'reversed' => false],
            ['text' => 'Prefiero pasar tiempo a solas que en reuniones grandes.', 'reversed' => true],
            ['text' => 'Me gusta probar cosas nuevas y distintas.', 'reversed' => false],
            ['text' => 'Prefiero las rutinas conocidas a los cambios.', 'reversed' => true],
            ['text' => 'Planifico mis tareas y las termino a tiempo.', 'reversed' => false],
            ['text' => 'Suelo dejar las cosas para después.', 'reversed' => true],
            ['text' => 'Me intereso por los problemas de los demás y trato de ayudar.', 'reversed' => false],
            ['text' => 'Cuando discuto, me cuesta ceder aunque no tenga la razón.', 'reversed' => true],
            ['text' => 'Me preocupo con facilidad por cosas que pueden salir mal.', 'reversed' => false],
            ['text' => 'Mantengo la calma bajo presión.', 'reversed' => true],
        ];
    }
}
