<?php

namespace App\Enums;

enum BudgetBand: string
{
    case UnderOneThousand = 'under-1k';
    case OneToThreeThousand = '1k-3k';
    case ThreeToTenThousand = '3k-10k';
    case OverTenThousand = '10k-plus';
    case NotSure = 'not-sure';

    public function label(): string
    {
        return match ($this) {
            self::UnderOneThousand => 'Under £1k',
            self::OneToThreeThousand => '£1–3k',
            self::ThreeToTenThousand => '£3–10k',
            self::OverTenThousand => '£10k+',
            self::NotSure => 'Not sure',
        };
    }
}
