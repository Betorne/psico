<?php

namespace App\Enums;

enum AnswerMode: string
{
    case Single = 'single';
    case Image = 'image';
    case Multiple = 'multiple';
    case Ordering = 'ordering';
    case ColorRanking = 'color_ranking';
    case Scale = 'scale';
    case Text = 'text';

    public function label(): string
    {
        return match ($this) {
            self::Single => 'Selección única',
            self::Image => 'Selección de imagen',
            self::Multiple => 'Selección múltiple',
            self::Ordering => 'Ordenamiento',
            self::ColorRanking => 'Ranking de colores',
            self::Scale => 'Escala numérica',
            self::Text => 'Respuesta de texto',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Single => 'El trabajador elige una sola opción.',
            self::Image => 'El trabajador elige una imagen entre varias opciones.',
            self::Multiple => 'El trabajador elige varias opciones dentro de un mínimo y máximo.',
            self::Ordering => 'El trabajador ordena todas las opciones según su preferencia.',
            self::ColorRanking => 'El trabajador ordena colores en rondas sucesivas.',
            self::Scale => 'El trabajador elige un valor dentro de una escala numérica.',
            self::Text => 'El trabajador escribe una respuesta libre.',
        };
    }

    public function usesOptions(): bool
    {
        return match ($this) {
            self::Single, self::Image, self::Multiple, self::Ordering, self::ColorRanking => true,
            self::Scale, self::Text => false,
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function defaultConfig(): array
    {
        return match ($this) {
            self::Single, self::Image, self::Ordering => ['shuffle' => false],
            self::Multiple => ['min' => 1, 'max' => 2, 'shuffle' => false],
            self::ColorRanking => ['rounds' => 2, 'shuffle' => false],
            self::Scale => ['min' => 1, 'max' => 5, 'scale' => 5, 'reverse' => false],
            self::Text => ['min' => 0, 'max' => 2000],
        };
    }

    public function answerView(): string
    {
        return 'answer-modes.'.$this->value;
    }

    public function reviewView(): string
    {
        return 'answer-review.'.$this->value;
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $mode) => [$mode->value => $mode->label()])
            ->all();
    }
}
