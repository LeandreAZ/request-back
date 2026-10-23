<?php

namespace App\Factory;

use App\Entity\Team;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<Team>
 */
final class TeamFactory extends PersistentObjectFactory
{
    public function __construct(
        private ?UserPasswordHasherInterface $passwordHasher = null,
    ) {
        parent::__construct();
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
            'label' => self::faker()->unique()->words(2, true),
            'founder' => UserFactory::new(),
            'password' => 'TeamQuest2026!',
        ];
    }

    #[\Override]
    protected function initialize(): static
    {
        return $this->afterInstantiate(function (Team $team): void {
            if (null !== $this->passwordHasher) {
                $team->setPassword($this->passwordHasher->hashPassword($team, $team->getPassword()));
            }
        });
    }
}
