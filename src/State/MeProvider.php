<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Entity\User;
use App\Service\CurrentPlayer;

/**
 * @implements ProviderInterface<User>
 */
final class MeProvider implements ProviderInterface
{
    public function __construct(private readonly CurrentPlayer $currentPlayer)
    {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): User
    {
        return $this->currentPlayer->get();
    }
}
