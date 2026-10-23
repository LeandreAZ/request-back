<?php

namespace App\Factory;

use App\Entity\Crew;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * Équipe de joueurs : des joueurs qui réalisent une chasse ensemble.
 *
 * @extends PersistentObjectFactory<Crew>
 */
final class CrewFactory extends PersistentObjectFactory
{
    // « Les Explorateurs » et « Les Curieux » sont réservés aux données fixes
    private const LABELS = [
        'Les Aventuriers', 'Les Détectives', 'Les Éclaireurs', 'Les Pisteurs', 'Les Limiers',
        'Les Fureteurs', 'Les Renards', 'Les Hiboux', 'Les Chercheurs d\'indices', 'Les Globe-trotteurs',
        'Les Énigmatiques', 'Les Sherlocks', 'Les Boussoles', 'Les Cartographes', 'Les Baroudeurs',
        'Les Lynx', 'Les Corsaires', 'Les Nomades', 'Les Dénicheurs', 'Les Astucieux',
        'Les Vagabonds', 'Les Flâneurs', 'Les Fouineurs', 'Les Intrépides', 'Les Arpenteurs',
        'Les Écureuils', 'Les Faucons', 'Les Loups', 'Les Randonneurs', 'Les Voyageurs',
    ];

    public function __construct(
        private ?UserPasswordHasherInterface $passwordHasher = null,
    ) {
        parent::__construct();
    }

    #[\Override]
    public static function class(): string
    {
        return Crew::class;
    }

    #[\Override]
    protected function defaults(): array|callable
    {
        return [
            'label' => self::faker()->unique()->randomElement(self::LABELS),
            'founder' => UserFactory::new(),
            'password' => 'CrewQuest2026!',
        ];
    }

    #[\Override]
    protected function initialize(): static
    {
        return $this->afterInstantiate(function (Crew $crew): void {
            if (null !== $this->passwordHasher) {
                $crew->setPassword($this->passwordHasher->hashPassword($crew, $crew->getPassword()));
            }
        });
    }
}
