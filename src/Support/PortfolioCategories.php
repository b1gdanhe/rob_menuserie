<?php

declare(strict_types=1);

namespace App\Support;

final class PortfolioCategories
{
    public const LABELS = [
        'cuisine' => 'Cuisines',
        'porte' => 'Portes',
        'escalier' => 'Escaliers',
        'mobilier' => 'Mobiliers',
        'exterieur' => 'Extérieurs',
        "objet d'art" => 'Arts',
    ];

    public static function keys(): array
    {
        return array_keys(self::LABELS);
    }
}
