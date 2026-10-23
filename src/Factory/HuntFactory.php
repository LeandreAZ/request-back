<?php

namespace App\Factory;

use App\Entity\Hunt;
use App\Enum\HuntDifficulty;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<Hunt>
 */
final class HuntFactory extends PersistentObjectFactory
{
    // déjà précédés de « de » pour se lire dans « Chasse du bâtiment M » ou « autour de la cafétéria »
    private const PLACES = [
        'du bâtiment M', 'du bâtiment Z', 'du bâtiment 13', 'de la bibliothèque', 'de la cafétéria',
        'de l\'amphi Recherche', 'du campus Moulin de la Housse', 'du campus Croix-Rouge',
        'du parc de Champagne', 'du centre-ville de Reims',
    ];

    public function __construct(
        private ?UserPasswordHasherInterface $passwordHasher = null,
    ) {
        parent::__construct();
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
        $isIndividual = self::faker()->boolean();

        return [
            // huntLabel : UNIQUE, 50 caractères max
            'label' => mb_substr(sprintf('Chasse %s n°%d', $place, self::faker()->unique()->numberBetween(1, 999)), 0, 50),
            // pas de nombre d'étapes ici : il dépend des énigmes créées ensuite
            'description' => sprintf(self::faker()->randomElement([
                'Jeu de piste autour %s',
                'Parcours d\'énigmes à faire en équipe autour %s',
                'Découverte %s en résolvant des énigmes',
            ]).'.', $place),
            'difficulty' => self::faker()->randomElement(HuntDifficulty::cases()),
            // huntDuration : > 0, en secondes (10 à 60 minutes)
            'duration' => self::faker()->numberBetween(2, 12) * 5 * 60,
            'dateStart' => $dateStart,
            'dateEnd' => $dateEnd,
            'available' => self::faker()->boolean(80),
            'image' => null,
            'team' => TeamFactory::new(),
            'isIndividual' => $isIndividual,
            // individuelle : nombre max d'inscrits ; en équipe : nombre max de joueurs par équipe
            'nbMaxParticipants' => $isIndividual ? self::faker()->numberBetween(1, 20) : self::faker()->numberBetween(3, 6),
            'password' => null,
        ];
    }

    public function unavailable(): static
    {
        return $this->with(['available' => false]);
    }

    /** Chasse jouée en équipe : nbMaxParticipants est alors le nombre max de joueurs dans une équipe. */
    public function team(): static
    {
        return $this->with(fn () => [
            'isIndividual' => false,
            'nbMaxParticipants' => self::faker()->numberBetween(3, 6),
        ]);
    }

    #[\Override]
    protected function initialize(): static
    {
        return $this
            ->afterInstantiate(function (Hunt $hunt): void {
                if ($hunt->getDateEnd() <= $hunt->getDateStart()) {
                    throw new \LogicException(sprintf('Chasse "%s" : la date de fin doit être postérieure à la date de début.', $hunt->getLabel()));
                }
                // huntPassword : facultatif, stocké haché comme celui des équipes
                if (null !== $this->passwordHasher && null !== $hunt->getPassword()) {
                    $hunt->setPassword($this->passwordHasher->hashPassword($hunt, $hunt->getPassword()));
                }
            })
        ;
    }
}
