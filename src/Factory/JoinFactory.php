<?php

namespace App\Factory;

use App\Entity\Join;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * Appartenance d'un joueur à une équipe de joueurs.
 *
 * @extends PersistentObjectFactory<Join>
 */
final class JoinFactory extends PersistentObjectFactory
{
    public function __construct()
    {
    }

    #[\Override]
    public static function class(): string
    {
        return Join::class;
    }

    #[\Override]
    protected function defaults(): array|callable
    {
        return [
            'participant' => UserFactory::new(),
            'crew' => CrewFactory::new(),
        ];
    }

    #[\Override]
    protected function initialize(): static
    {
        return $this;
    }
}
