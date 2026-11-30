<?php

namespace App\Enums;

enum ProjectType: string
{
    case Website = 'website';
    case WebApplication = 'web-application';
    case OnlineShop = 'online-shop';
    case Consulting = 'consulting';
    case ScribeMesDemo = 'scribe-demo';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Website => 'Website',
            self::WebApplication => 'Web application',
            self::OnlineShop => 'Online shop',
            self::Consulting => 'Consulting',
            self::ScribeMesDemo => 'Scribe MES demo',
            self::Other => 'Other',
        };
    }
}
