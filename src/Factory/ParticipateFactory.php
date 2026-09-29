<?php

namespace App\Factory;

use App\Entity\Participate;
use App\Enum\ParticipationStatus;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<Participate>
 */
final class ParticipateFactory extends PersistentObjectFactory
{
    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#factories-as-services
     *
     * @todo inject services if required
     */
    public function __construct()
    {
    }

    #[\Override]
    public static function class(): string
    {
        return Participate::class;
    }

    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#model-factories
     *
     * @todo add your default values here
     */
    #[\Override]
    protected function defaults(): array|callable
    {
        return [
            'currentMalus' => self::faker()->randomNumber(),
            'currentRiddle' => self::faker()->randomNumber(),
            'currentTime' => self::faker()->randomNumber(),
            'hunt' => HuntFactory::new(),
            'participant' => UserFactory::new(),
            'participationStatus' => self::faker()->randomElement(ParticipationStatus::cases()),
            'score' => self::faker()->randomNumber(),
        ];
    }

    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#initialization
     */
    #[\Override]
    protected function initialize(): static
    {
        return $this
            // ->afterInstantiate(function(Participate $participate): void {})
        ;
    }
}
