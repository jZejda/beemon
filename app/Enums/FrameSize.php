<?php

namespace App\Enums;

/**
 * Běžné rámkové míry (šířka × výška rámku v cm). Vlastní míry
 * a oblíbené si včelařství ukládá do tabulky frame_sizes, viz App\Support\FrameCatalog.
 * Hodnota případu se ukládá k nástavku, neměnit.
 */
enum FrameSize: string
{
    case S39x24 = '39x24';
    case S39x28 = '39x28';
    case S39x14 = '39x14';
    case S39x12 = '39x12';
    case S39x15 = '39x15';
    case S39x17 = '39x17';
    case S39x275 = '39x27.5';
    case S39x30 = '39x30';
    case S37x30 = '37x30';
    case Optimal17 = '42x17';
    case Optimal275 = '42x27.5';
    case Langstroth232 = '44.8x23.2';
    case Langstroth185 = '44.8x18.5';
    case Langstroth159 = '44.8x15.9';
    case Langstroth137 = '44.8x13.7';
    case Dadant30 = '43.5x30';
    case Dadant159 = '43.5x15.9';
    case Zander = '42x22';

    /** Obchodní nebo vžité jméno míry, pokud nějaké má. */
    public function tradeName(): ?string
    {
        return match ($this) {
            self::S39x24 => 'Adamcova',
            self::S37x30 => 'Čechoslovák',
            self::Optimal17, self::Optimal275 => 'Optimal',
            self::Langstroth232, self::Langstroth185, self::Langstroth159, self::Langstroth137 => 'Langstroth',
            self::Dadant30, self::Dadant159 => 'Dadant',
            self::Zander => 'Zander',
            default => null,
        };
    }

    public function width(): float
    {
        return (float) explode('x', $this->value)[0];
    }

    public function height(): float
    {
        return (float) explode('x', $this->value)[1];
    }

    /** Na sebe jdou dát jen nástavky stejného půdorysu; stejná šířka rámku ho ještě nezaručuje. */
    public function footprint(): string
    {
        return match ($this) {
            self::Optimal17, self::Optimal275 => 'optimal',
            self::Zander => 'zander',
            default => (string) $this->width(),
        };
    }
}
