<?php

namespace App\Factory;

use App\Entity\Riddle;
use App\Enum\RiddleDifficulty;
use App\Enum\RiddleType;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<Riddle>
 */
final class RiddleFactory extends PersistentObjectFactory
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
        return Riddle::class;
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
            'difficulty' => self::faker()->randomElement(RiddleDifficulty::cases()),
            'hunt' => HuntFactory::new(),
            'latitude' => self::faker()->randomFloat(),
            'locationImage' => self::faker()->text(255),
            'locationText' => self::faker()->text(255),
            'longitude' => self::faker()->randomFloat(),
            'malus' => self::faker()->randomNumber(),
            'riddleOrder' => self::faker()->randomNumber(),
            'solution' => self::faker()->text(255),
            'title' => self::faker()->text(50),
            'type' => self::faker()->randomElement(RiddleType::cases()),
        ];
    }

    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#initialization
     */
    #[\Override]
    protected function initialize(): static
    {
        return $this
            // ->afterInstantiate(function(Riddle $riddle): void {})
        ;
    }
}
