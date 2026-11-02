<?php

namespace App\Enums;

// Default KampusKit, bukan skala universal seluruh kampus.
enum AcademicGrade: string
{
    case A = 'A';
    case AB = 'AB';
    case B = 'B';
    case BC = 'BC';
    case C = 'C';
    case D = 'D';
    case E = 'E';

    public const SCALE = 100;

    public function points(): int
    {
        return match ($this) {
            self::A => 400, self::AB => 350, self::B => 300,
            self::BC => 250, self::C => 200, self::D => 100, self::E => 0,
        };
    }
}
