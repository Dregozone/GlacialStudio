<?php

namespace App\Enums;

enum PageEventName: string
{
    case CtaClick = 'cta_click';
    case ProductClick = 'product_click';
    case FormStart = 'form_start';
    case FormSubmit = 'form_submit';

    /**
     * Events the browser may send. Form submits are recorded server-side when a message is saved.
     *
     * @return list<self>
     */
    public static function fromBrowser(): array
    {
        return [self::CtaClick, self::ProductClick, self::FormStart];
    }
}
