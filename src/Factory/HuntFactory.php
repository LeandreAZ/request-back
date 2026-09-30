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
    private const PLACES = [
        'bâtiment M', 'bâtiment Z', 'bâtiment 13', 'la bibliothèque', 'la cafétéria',
        'l\'amphi Recherche', 'campus Moulin de la Housse', 'campus Croix-Rouge',
        'parc de Champagne', 'centre-ville de Reims',
    ];

    public function __construct()
    {
    }

    #[\Override]
    public static function class(): string
    {
        return Hunt::class;
    }

    #[\Override]
    protected function defaults(): array|callable
    {
        $place = self::faker()->randomElement(self::PLACES);

        // Contrainte : huntDateEnd > huntDateStart (la fin est toujours calculée à partir du début)
        $dateStart = \DateTimeImmutable::createFromMutable(
            self::faker()->dateTimeBetween('-2 months', '+2 months')
        )->setTime(self::faker()->numberBetween(8, 14), 0);
        $dateEnd = $dateStart
            ->modify(sprintf('+%d days', self::faker()->numberBetween(1, 90)))
            ->setTime(18, 0);

        return [
            // huntLabel : UNIQUE, 50 caractères max
            'label' => mb_substr(sprintf('Chasse %s n°%d', $place, self::faker()->unique()->numberBetween(1, 999)), 0, 50),
            'description' => sprintf('Parcours de %d étapes autour de %s.', self::faker()->numberBetween(3, 8), $place),
            'difficulty' => self::faker()->randomElement(HuntDifficulty::cases()),
            // huntDuration : > 0, en minutes
            'duration' => self::faker()->numberBetween(2, 12) * 5,
            'dateStart' => $dateStart,
            'dateEnd' => $dateEnd,
            'available' => self::faker()->boolean(80),
            'image' => null,
            'team' => TeamFactory::new(),
        ];
    }

    public function unavailable(): static
    {
        return $this->with(['available' => false]);
    }

    #[\Override]
    protected function initialize(): static
    {
        return $this
            ->afterInstantiate(function (Hunt $hunt): void {
                if ($hunt->getDateEnd() <= $hunt->getDateStart()) {
                    throw new \LogicException(sprintf('Chasse "%s" : la date de fin doit être postérieure à la date de début.', $hunt->getLabel()));
                }
            })
        ;
    }
}
