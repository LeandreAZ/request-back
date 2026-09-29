<?php

namespace App\Factory;

use App\Entity\Hunt;
use App\Enum\HuntDifficulty;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<Hunt>
 */
final class HuntFactory extends PersistentObjectFactory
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
        return Hunt::class;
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
            'available' => self::faker()->boolean(),
            'dateEnd' => \DateTimeImmutable::createFromMutable(self::faker()->dateTime()),
            'dateStart' => \DateTimeImmutable::createFromMutable(self::faker()->dateTime()),
            'description' => self::faker()->text(255),
            'difficulty' => self::faker()->randomElement(HuntDifficulty::cases()),
            'duration' => self::faker()->randomNumber(),
            'image' => self::faker()->text(255),
            'label' => self::faker()->text(50),
            'team' => TeamFactory::new(),
        ];
    }

    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#initialization
     */
    #[\Override]
    protected function initialize(): static
    {
        return $this
            // ->afterInstantiate(function(Hunt $hunt): void {})
        ;
    }
}
