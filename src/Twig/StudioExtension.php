<?php

namespace App\Twig;

use App\Entity\Team;
use App\Service\ActiveTeam;
use Symfony\Component\Routing\RouterInterface;
use Twig\Attribute\AsTwigFunction;

/**
 * Données communes à toutes les pages du Studio : onglets et équipe active.
 */
final readonly class StudioExtension
{
    /** onglets du Studio, dans l'ordre d'affichage */
    private const TABS = [
        ['key' => 'hunts', 'label' => 'Mes chasses', 'route' => 'studio_hunt_index'],
        ['key' => 'hunt_new', 'label' => 'Créer une chasse', 'route' => 'studio_hunt_new'],
        ['key' => 'riddles', 'label' => 'Énigmes', 'route' => 'studio_riddle_hunts'],
        ['key' => 'teams', 'label' => 'Équipes', 'route' => 'studio_team_index'],
    ];

    public function __construct(
        private ActiveTeam $activeTeam,
        private RouterInterface $router,
    ) {
    }

    /**
     * @return list<array{key: string, label: string, route: string}>
     */
    #[AsTwigFunction('studio_tabs')]
    public function tabs(): array
    {
        $routes = $this->router->getRouteCollection();

        return array_values(array_filter(self::TABS, fn (array $tab) => null !== $routes->get($tab['route'])));
    }

    #[AsTwigFunction('studio_active_team')]
    public function activeTeam(): ?Team
    {
        return $this->activeTeam->get();
    }
}
