<?php

namespace App\Story;

use App\Enum\HuntDifficulty;
use App\Factory\BelongFactory;
use App\Factory\HuntFactory;
use App\Factory\TeamFactory;
use App\Factory\UserFactory;
use Zenstruck\Foundry\Story;

use function Zenstruck\Foundry\faker;

final class UserTeamHuntStory extends Story
{
    public function build(): void
    {
        $this->buildNonFakeData();
        $this->buildFakeData();
    }

    /**
     * données non factices : valeurs imposées par le dossier d'analyse.
     *  un compte par rôle (participant, concepteur, administrateur)
     *  une chasse indisponible (huntNoel) qui ne doit pas apparaître aux participants
     *  claire et hugo appartiennent à l'équipe M.
     */
    private function buildNonFakeData(): void
    {
        $claire = UserFactory::new()->designer()->create([
            'lastName' => 'Demo',
            'firstName' => 'Demo',
            'email' => 'contributor@example.test',
            'password' => 'Design2026!',
            'image' => '/images/users/1.jpg',
            'createdAt' => new \DateTimeImmutable('2026-09-01 09:00:00'),
        ]);
        $hugo = UserFactory::new()->designer()->create([
            'lastName' => 'Demo',
            'firstName' => 'Demo',
            'email' => 'contributor@example.test',
            'password' => 'Design2026!',
            'image' => null,
            'createdAt' => new \DateTimeImmutable('2026-09-01 09:10:00'),
        ]);
        $nadia = UserFactory::new()->admin()->create([
            'lastName' => 'Demo',
            'firstName' => 'Demo',
            'email' => 'contributor@example.test',
            'password' => 'Admin2026!',
            'image' => '/images/users/3.jpg',
            'createdAt' => new \DateTimeImmutable('2026-09-01 09:20:00'),
        ]);
        $lucas = UserFactory::createOne([
            'lastName' => 'Demo',
            'firstName' => 'Demo',
            'email' => 'contributor@example.test',
            'password' => 'Player2026!',
            'image' => null,
            'createdAt' => new \DateTimeImmutable('2026-09-05 11:00:00'),
        ]);
        $emma = UserFactory::createOne([
            'lastName' => 'Demo',
            'firstName' => 'Demo',
            'email' => 'contributor@example.test',
            'password' => 'Player2026!',
            'image' => '/images/users/5.jpg',
            'createdAt' => new \DateTimeImmutable('2026-09-05 11:30:00'),
        ]);
        $thomas = UserFactory::createOne([
            'lastName' => 'Demo',
            'firstName' => 'Demo',
            'email' => 'contributor@example.test',
            'password' => 'Player2026!',
            'image' => null,
            'createdAt' => new \DateTimeImmutable('2026-09-06 08:45:00'),
        ]);
        $teamM = TeamFactory::createOne(['label' => 'Équipe Bâtiment M']);
        $teamCroixRouge = TeamFactory::createOne(['label' => 'Équipe Croix-Rouge']);
        BelongFactory::createOne(['participant' => $claire, 'team' => $teamM]);
        BelongFactory::createOne(['participant' => $hugo, 'team' => $teamM]);
        BelongFactory::createOne(['participant' => $nadia, 'team' => $teamCroixRouge]);

        $huntM = HuntFactory::createOne([
            'label' => 'Chasse du bâtiment M',
            'description' => 'Parcours en quatre étapes dans le bâtiment M',
            'difficulty' => HuntDifficulty::MEDIUM,
            'duration' => 45,
            'dateStart' => new \DateTimeImmutable('2026-09-15 08:00:00'),
            'dateEnd' => new \DateTimeImmutable('2026-12-19 18:00:00'),
            'available' => true,
            'image' => '/images/hunts/1.jpg',
            'team' => $teamM,
        ]);
        $huntCroixRouge = HuntFactory::createOne([
            'label' => 'Parcours Croix-Rouge',
            'description' => 'Découverte du campus Croix-Rouge',
            'difficulty' => HuntDifficulty::EASY,
            'duration' => 20,
            'dateStart' => new \DateTimeImmutable('2026-09-10 08:00:00'),
            'dateEnd' => new \DateTimeImmutable('2026-10-31 18:00:00'),
            'available' => true,
            'image' => '/images/hunts/2.jpg',
            'team' => $teamCroixRouge,
        ]);
        $huntNoel = HuntFactory::new()->unavailable()->create([
            'label' => 'Chasse de Noël',
            'description' => 'Parcours festif en cours de conception',
            'difficulty' => HuntDifficulty::HARD,
            'duration' => 60,
            'dateStart' => new \DateTimeImmutable('2026-12-01 08:00:00'),
            'dateEnd' => new \DateTimeImmutable('2026-12-20 18:00:00'),
            'image' => null,
            'team' => $teamM,
        ]);

        foreach (compact('claire', 'hugo', 'nadia', 'lucas', 'emma', 'thomas', 'teamM', 'teamCroixRouge', 'huntM', 'huntCroixRouge', 'huntNoel') as $name => $object) {
            $this->addState($name, $object);
        }
    }

    private function buildFakeData(): void
    {
        UserFactory::createMany(30, ['roles' => ['ROLE_USER']]);

        $teams = TeamFactory::createMany(4);
        foreach ($teams as $team) {
            BelongFactory::createMany(2, [
                'team' => $team,
                'participant' => UserFactory::new(['roles' => ['ROLE_USER', 'ROLE_DESIGNER']]),
            ]);
        }

        $this->addToPool('fakeHunts', HuntFactory::createMany(10, fn () => [
            'team' => faker()->randomElement($teams),
        ]));
    }
}
