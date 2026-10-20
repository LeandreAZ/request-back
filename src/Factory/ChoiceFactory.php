<?php

namespace App\Factory;

use App\Entity\Choice;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<Choice>
 */
final class ChoiceFactory extends PersistentObjectFactory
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
        return Choice::class;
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
            // faux par défaut : c'est le scénario qui désigne l'unique bonne réponse d'un QCM
            'isCorrect' => false,
            'label' => self::faker()->randomElement(['Vrai', 'Faux', 'Au premier étage', 'Au rez-de-chaussée', 'À la bibliothèque', 'À la cafétéria']),
            'riddleId' => RiddleFactory::new(),
        ];
    }

    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#initialization
     */
    #[\Override]
    protected function initialize(): static
    {
        return $this
            // ->afterInstantiate(function(Choice $choice): void {})
        ;
    }
}
