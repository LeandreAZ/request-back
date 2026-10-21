<?php

namespace App\Factory;

use App\Entity\Compete;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * Participation d'une équipe de joueurs à une chasse en équipe.
 *
 * @extends PersistentObjectFactory<Compete>
 */
final class CompeteFactory extends PersistentObjectFactory
{
    public function __construct()
    {
    }

    #[\Override]
    public static function class(): string
    {
        return Compete::class;
    }

    #[\Override]
    protected function defaults(): array|callable
    {
        return [
            'crew' => CrewFactory::new(),
            'hunt' => HuntFactory::new()->team(),
            // crewScore : temps total de l'équipe en secondes, malus compris (le plus petit gagne)
            'crewScore' => self::faker()->numberBetween(600, 5400),
        ];
    }

    #[\Override]
    protected function initialize(): static
    {
        return $this;
    }
}
