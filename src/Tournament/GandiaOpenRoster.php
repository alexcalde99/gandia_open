<?php

declare(strict_types=1);

namespace App\Tournament;

/**
 * Listado real de jugadores del Gandia Open 26/27 repartido por grupo de liguilla.
 *
 * Lo consumen el seed inicial (app:seed-gandia-open) y la sincronización del roster
 * sobre un torneo ya creado (app:sync-gandia-open-roster).
 */
final class GandiaOpenRoster
{
    /**
     * @var array<string, list<string>>
     */
    public const GROUPS = [
        'A' => [
            'Gaston Rocca',
            'Pablo Perez',
            'Carlos Miñana',
            'Jacobo Orihuel',
            'Rafa Rovira',
            'Antón Omarrementeria',
            'Domingo Moreno',
            'Pablo Moreno',
            'Borja Monzo',
            'Jan Henkel',
            'Pepelu G.C',
            'Ciprian Iovan',
        ],
        'B' => [
            'Dani Roche',
            'Jorge Pérez',
            'Audrius Dron',
            'Víctor Vidal',
            'Victor Gregori',
            'Vicent Martínez',
            'Alex Calderón',
            'Antonio Soriano',
            'Carlos Gamez',
            'Albert Vidal',
            'Vicente Pellicer',
        ],
    ];

    /**
     * Jugadores con la inscripción marcada como pagada (✅ del listado del club).
     *
     * @var list<string>
     */
    public const PAID = [
        'Antonio Soriano',
        'Dani Roche',
        'Jan Henkel',
        'Gaston Rocca',
        'Pablo Perez',
        'Carlos Miñana',
        'Vicente Pellicer',
        'Jacobo Orihuel',
        'Rafa Rovira',
        'Antón Omarrementeria',
        'Ciprian Iovan',
        'Pepelu G.C',
        'Audrius Dron',
        'Carlos Gamez',
        'Domingo Moreno',
        'Víctor Vidal',
        'Albert Vidal',
        'Jorge Pérez',
        'Pablo Moreno',
        'Victor Gregori',
    ];

    /**
     * @return list<string>
     */
    public static function playerNames(): array
    {
        return array_merge(...array_values(self::GROUPS));
    }

    public static function isPaid(string $name): bool
    {
        return in_array($name, self::PAID, true);
    }
}
