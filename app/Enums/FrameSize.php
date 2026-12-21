<?php

namespace App\Enums;

/**
 * Rámkové míry nástavků (šířka × výška rámku v cm). Na sebe jdou dát nástavky stejného půdorysu.
 */
enum FrameSize: string
{
    case S39x24 = '39x24';
    case S39x28 = '39x28';
    case S39x14 = '39x14';
    case S39x12 = '39x12';

    public function label(): string
    {
        return str_replace('x', '×', $this->value);
    }

    public function footprint(): string
    {
        return explode('x', $this->value)[0];
    }

    public function height(): int
    {
        return (int) explode('x', $this->value)[1];
    }
}
