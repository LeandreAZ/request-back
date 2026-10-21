<?php

namespace App\Story;

use App\Entity\Hunt;
use App\Enum\HuntDifficulty;
use App\Factory\BelongFactory;
use App\Factory\CompeteFactory;
use App\Factory\CrewFactory;
use App\Factory\HuntFactory;
use App\Factory\JoinFactory;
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
     *  lucas et emma forment Les Explorateurs, thomas Les Curieux.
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
        $teamM = TeamFactory::createOne([
            'label' => 'Équipe Bâtiment M',
            'founder' => $claire,
            'password' => 'Team2026!',
        ]);
        $teamCroixRouge = TeamFactory::createOne([
            'label' => 'Équipe Croix-Rouge',
            'founder' => $nadia,
            'password' => 'Team2026!',
        ]);
        BelongFactory::createOne(['participant' => $claire, 'team' => $teamM]);
        BelongFactory::createOne(['participant' => $hugo, 'team' => $teamM]);
        BelongFactory::createOne(['participant' => $nadia, 'team' => $teamCroixRouge]);

        $crewExplorateurs = CrewFactory::createOne([
            'label' => 'Les Explorateurs',
            'founder' => $lucas,
            'password' => 'Crew2026!',
        ]);
        $crewCurieux = CrewFactory::createOne([
            'label' => 'Les Curieux',
            'founder' => $thomas,
            'password' => 'Crew2026!',
        ]);
        JoinFactory::createOne(['participant' => $lucas, 'crew' => $crewExplorateurs]);
        JoinFactory::createOne(['participant' => $emma, 'crew' => $crewExplorateurs]);
        JoinFactory::createOne(['participant' => $thomas, 'crew' => $crewCurieux]);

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
            'isIndividual' => true,
            'nbMaxParticipants' => 50,
            'password' => null,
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
            'isIndividual' => true,
            'nbMaxParticipants' => 30,
            'password' => null,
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
            // privée et en équipe : nbMaxParticipants compte des équipes de joueurs
            'isIndividual' => false,
            'nbMaxParticipants' => 15,
            'password' => 'Noel2026!',
        ]);

        foreach (compact('claire', 'hugo', 'nadia', 'lucas', 'emma', 'thomas', 'teamM', 'teamCroixRouge', 'crewExplorateurs', 'crewCurieux', 'huntM', 'huntCroixRouge', 'huntNoel') as $name => $object) {
            $this->addState($name, $object);
        }
    }

    private function buildFakeData(): void
    {
        $players = UserFactory::createMany(30, ['roles' => ['ROLE_USER']]);

        // équipes de conception : 2 concepteurs, le fondateur est l'un des deux
        $teams = [];
        for ($i = 0; $i < 4; ++$i) {
            $designers = UserFactory::new()->designer()->many(2)->create();
            $team = TeamFactory::createOne(['founder' => faker()->randomElement($designers)]);
            foreach ($designers as $designer) {
                BelongFactory::createOne(['participant' => $designer, 'team' => $team]);
            }
            $teams[] = $team;
        }

        $hunts = HuntFactory::createMany(10, fn () => [
            'team' => faker()->randomElement($teams),
        ]);
        $this->addToPool('fakeHunts', $hunts);

        // équipes de joueurs : 3 à 5 joueurs générés, le fondateur est l'un d'eux
        $crews = [];
        for ($i = 0; $i < 8; ++$i) {
            $members = faker()->randomElements($players, faker()->numberBetween(3, 5));
            $crew = CrewFactory::createOne(['founder' => faker()->randomElement($members)]);
            foreach ($members as $member) {
                JoinFactory::createOne(['participant' => $member, 'crew' => $crew]);
            }
            $crews[] = $crew;
        }
        $this->addToPool('fakeCrews', $crews);

        // chaque équipe joue 0 ou 1 chasse en équipe disponible, sans dépasser nbMaxParticipants (compté en équipes)
        $teamHunts = array_values(array_filter($hunts, fn (Hunt $hunt) => !$hunt->isIndividual() && $hunt->isAvailable()));
        $registered = [];
        foreach ($crews as $crew) {
            $openHunts = array_values(array_filter($teamHunts, fn (Hunt $hunt) => ($registered[$hunt->getId()] ?? 0) < $hunt->getNbMaxParticipants()));
            if ([] === $openHunts || faker()->boolean(30)) {
                continue;
            }
            $hunt = faker()->randomElement($openHunts);
            // crewScore : temps total en secondes, malus compris, autour de la durée estimée de la chasse
            $estimated = $hunt->getDuration() * 60;
            CompeteFactory::createOne([
                'crew' => $crew,
                'hunt' => $hunt,
                'crewScore' => faker()->numberBetween((int) ($estimated * 0.6), $estimated * 2),
            ]);
            $registered[$hunt->getId()] = ($registered[$hunt->getId()] ?? 0) + 1;
        }
    }
}
