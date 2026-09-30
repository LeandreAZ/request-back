<?php

namespace App\Factory;

use App\Entity\Team;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<Team>
 */
final class TeamFactory extends PersistentObjectFactory
{
    public function __construct()
    {
    }

    #[\Override]
    public static function class(): string
    {
        return Team::class;
    }

    #[\Override]
    protected function defaults(): array|callable
    {
        return [
            // teamLabel : UNIQUE, 50 caractères max
            'label' => 'Équipe '.self::faker()->unique()->lastName(),
        ];
    }

    #[\Override]
    protected function initialize(): static
    {
        return $this;
    }
}
