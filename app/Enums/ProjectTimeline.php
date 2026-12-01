<?php

namespace App\Enums;

enum ProjectTimeline: string
{
    case Asap = 'asap';
    case OneToThreeMonths = '1-3-months';
    case ThreeToSixMonths = '3-6-months';
    case Flexible = 'flexible';

    public function label(): string
    {
        return match ($this) {
            self::Asap => 'ASAP',
            self::OneToThreeMonths => '1–3 months',
            self::ThreeToSixMonths => '3–6 months',
            self::Flexible => 'Flexible',
        };
    }
}
