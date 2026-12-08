<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

class Format
{
    /**
     * Montant formaté "1 350 000 DJF", isolé en LTR pour rester lisible
     * dans une page en arabe (sinon les groupes de chiffres s'inversent).
     */
    public static function money(float|int|string|null $amount, ?string $currency = null): HtmlString
    {
        $text = number_format((float) $amount, 0, ',', ' ').($currency ? ' '.$currency : '');

        return new HtmlString('<bdi dir="ltr" class="text-nowrap">'.e($text).'</bdi>');
    }
}
