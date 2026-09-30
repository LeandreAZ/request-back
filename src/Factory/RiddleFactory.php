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
            'hunt' => HuntFactory::new(),
            'title' => self::faker()->text(50),
            'type' => self::faker()->randomElement(RiddleType::cases()),
            'difficulty' => self::faker()->randomElement(RiddleDifficulty::cases()),
            'riddleOrder' => self::faker()->numberBetween(1, 15),
            'malus' => self::faker()->numberBetween(5, 50),

            // Pour les champs nullable :

            'locationText' => self::faker()->optional()->text(255),
            'locationImage' => self::faker()->optional()->imageUrl(),
            'solution' => self::faker()->optional()->word(),
            'latitude' => self::faker()->optional()->latitude(),
            'longitude' => self::faker()->optional()->longitude(),
        ];
    }

    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#initialization
     */
    #[\Override]
    protected function initialize(): static
    {
        return $this;
    }
}
