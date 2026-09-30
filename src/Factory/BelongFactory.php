<?php

namespace App\Factory;

use App\Entity\Belong;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * Appartenance d'un utilisateur (concepteur) à une équipe.
 *
 * @extends PersistentObjectFactory<Belong>
 */
final class BelongFactory extends PersistentObjectFactory
{
    public function __construct()
    {
    }

    #[\Override]
    public static function class(): string
    {
        return Belong::class;
    }

    #[\Override]
    protected function defaults(): array|callable
    {
        return [
            'participant' => UserFactory::new()->designer(),
            'team' => TeamFactory::new(),
        ];
    }

    #[\Override]
    protected function initialize(): static
    {
        return $this;
    }
}
