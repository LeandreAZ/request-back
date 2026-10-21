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
            // crewScore : 0 comme en base, calculé ensuite à partir des participations des membres
            'crewScore' => 0,
        ];
    }

    #[\Override]
    protected function initialize(): static
    {
        return $this;
    }
}
