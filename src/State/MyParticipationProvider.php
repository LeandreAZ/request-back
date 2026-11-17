<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Entity\Participate;
use App\Repository\ParticipateRepository;
use App\Service\CurrentPlayer;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @implements ProviderInterface<Participate>
 */
final class MyParticipationProvider implements ProviderInterface
{
    public function __construct(
        private readonly ParticipateRepository $participateRepository,
        private readonly CurrentPlayer $currentPlayer,
        private readonly ClockInterface $clock,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): Participate
    {
        $participation = $this->participateRepository->findOneBy([
            'participant' => $this->currentPlayer->get(),
            'hunt' => $uriVariables['huntId'],
        ]) ?? throw new NotFoundHttpException('You did not join this hunt.');

        return $participation->setClockReference($this->clock->now());
    }
}
