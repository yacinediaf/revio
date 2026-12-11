<?php

namespace App\Enums;

use App\ProgramTypes\ProgramTypeStrategy;
use App\ProgramTypes\StampsStrategy;

enum ProgramType: string
{
    case Stamps = 'stamps';

    /**
     * The strategy that decides what a pass of this type shows.
     */
    public function strategy(): ProgramTypeStrategy
    {
        return match ($this) {
            self::Stamps => new StampsStrategy,
        };
    }
}
