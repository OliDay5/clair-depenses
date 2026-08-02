<?php

declare(strict_types=1);

/** @return array<int, array{name: string, color: string}> */
function clair_default_category_definitions(): array
{
    return [
        ['name' => 'Banque', 'color' => '#6656D9'],
        ['name' => 'Streaming', 'color' => '#EE5D75'],
        ['name' => 'Web & cloud', 'color' => '#2D8CFF'],
        ['name' => 'Télécom', 'color' => '#16A29A'],
        ['name' => 'Énergie', 'color' => '#EFA934'],
        ['name' => 'Assurance', 'color' => '#7D6FE5'],
        ['name' => 'Maison', 'color' => '#54A66D'],
        ['name' => 'Appartement', 'color' => '#9B6B43'],
        ['name' => 'Transport', 'color' => '#E57D3D'],
        ['name' => 'Santé', 'color' => '#EF6AA6'],
        ['name' => 'Mutuelle', 'color' => '#D34F73'],
        ['name' => 'Enfants', 'color' => '#F29C46'],
        ['name' => 'Sport', 'color' => '#4C8FDE'],
        ['name' => 'Loisirs', 'color' => '#4D97C8'],
        ['name' => 'Indépendant complémentaire', 'color' => '#7A5CFA'],
        ['name' => 'Autre', 'color' => '#8B93A1'],
    ];
}

/** @return array<int, string> */
function clair_categories(): array
{
    return array_column(clair_default_category_definitions(), 'name');
}
