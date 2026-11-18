<?php

namespace App\Story;

use App\Entity\Compete;
use App\Entity\Hunt;
use App\Entity\Participate;
use App\Entity\Riddle;
use App\Entity\User;
use App\Enum\ParticipationStatus;
use App\Factory\JoinFactory;
use App\Factory\ParticipateFactory;
use App\Factory\PlayFactory;
use App\Factory\RiddleFactory;
use App\Factory\UserFactory;
use Zenstruck\Foundry\Story;

use function Zenstruck\Foundry\faker;
use function Zenstruck\Foundry\Persistence\save;

/**
 * progression des joueurs : participate
 * et play, puis le score des équipes de joueurs (compete).
 */
final class GameProgressStory extends Story
{
    private const NAMED_USERS = ['claire', 'hugo', 'nadia', 'lucas', 'emma', 'thomas'];

    public function build(): void
    {
        $this->buildNonFakeData();
        $this->buildFakeData();
    }

    /**
     * données non factices venant du document d'analyse.
     */
    private function buildNonFakeData(): void
    {
        [$huntM, $riddlesM] = $this->huntOf('Le repas de midi');
        [$huntCroixRouge, $riddlesCR] = $this->huntOf('La bibliothèque');

        $lucas = UserTeamHuntStory::get('lucas');
        $emma = UserTeamHuntStory::get('emma');
        $thomas = UserTeamHuntStory::get('thomas');
        $this->participate($lucas, $huntM, $riddlesM, ParticipationStatus::IN_PROGRESS, [
            [1, 95],
            [2, 140],
        ], new \DateTimeImmutable());
        $this->participate($emma, $huntM, $riddlesM, ParticipationStatus::FINISHED, [
            [1, 80],
            [1, 60],
            [1, 210],
            [1, 120],
        ]);
        $this->participate($thomas, $huntCroixRouge, $riddlesCR, ParticipationStatus::PAUSED, [
            [1, 150],
        ]);
        $this->participate($emma, $huntCroixRouge, $riddlesCR, ParticipationStatus::FINISHED, [
            [1, 110],
            [1, 180],
        ]);
        $this->participate($lucas, $huntCroixRouge, $riddlesCR, ParticipationStatus::FINISHED, [
            [1, 70],
            [1, 130],
        ]);

        // chasse en équipe : lucas 1200 et emma 1470 (Les Explorateurs), thomas 1600 (Les Curieux)
        $huntCentreVille = UserTeamHuntStory::get('huntCentreVille');
        $riddlesCV = $this->riddlesOf($huntCentreVille);
        $this->crewScore(UserTeamHuntStory::get('competeExplorateurs'), [
            $this->participate($lucas, $huntCentreVille, $riddlesCV, ParticipationStatus::FINISHED, [
                [1, 300],
                [2, 380],
                [1, 500],
            ]),
            $this->participate($emma, $huntCentreVille, $riddlesCV, ParticipationStatus::FINISHED, [
                [1, 400],
                [1, 480],
                [2, 550],
            ]),
        ]);
        $this->crewScore(UserTeamHuntStory::get('competeCurieux'), [
            $this->participate($thomas, $huntCentreVille, $riddlesCV, ParticipationStatus::FINISHED, [
                [1, 520],
                [3, 560],
                [1, 480],
            ]),
        ]);
    }

    /**
     * chaque utilisateur généré joue 0 à 2 chasses.
     */
    private function buildFakeData(): void
    {
        $hunts = [$this->huntOf('Le repas de midi'), $this->huntOf('La bibliothèque')];
        $namedIds = [];
        foreach (self::NAMED_USERS as $name) {
            $namedIds[] = UserTeamHuntStory::get($name)->getId();
        }
        foreach (UserFactory::repository()->findAll() as $user) {
            if (in_array($user->getId(), $namedIds)) {
                continue;
            }
            [$hunt, $riddles] = faker()->randomElement($hunts);
            $solved = faker()->numberBetween(0, count($riddles));
            $status = $solved === count($riddles)
                ? ParticipationStatus::FINISHED
                : faker()->randomElement([ParticipationStatus::IN_PROGRESS, ParticipationStatus::PAUSED]);
            $plays = [];
            for ($i = 0; $i < $solved; ++$i) {
                $plays[] = [faker()->numberBetween(1, 4), faker()->numberBetween(30, 400)];
            }

            $this->participate($user, $hunt, $riddles, $status, $plays);
        }

        // chasses en équipe : une participation par membre, la plupart terminées
        foreach (UserTeamHuntStory::getPool('fakeCompetes') as $compete) {
            $riddles = $this->riddlesOf($compete->getHunt());
            $participations = [];
            foreach (JoinFactory::repository()->findBy(['crew' => $compete->getCrew()]) as $join) {
                $finished = faker()->boolean(80);
                $plays = [];
                for ($i = $finished ? count($riddles) : faker()->numberBetween(0, count($riddles) - 1); $i > 0; --$i) {
                    $plays[] = [faker()->numberBetween(1, 4), faker()->numberBetween(30, 400)];
                }
                $status = $finished ? ParticipationStatus::FINISHED : ParticipationStatus::IN_PROGRESS;
                $participations[] = $this->participate($join->getParticipant(), $compete->getHunt(), $riddles, $status, $plays);
            }
            $this->crewScore($compete, $participations);
        }
    }

    /**
     * crewScore = somme des scores des membres ayant terminé × huntNbMaxParticipants / nombre de membres ayant terminé, arrondi ;
     * 0 tant que personne n'a terminé.
     *
     * @param list<Participate> $participations participations des membres de l'équipe sur la chasse
     */
    private function crewScore(Compete $compete, array $participations): void
    {
        $scores = [];
        foreach ($participations as $participation) {
            if (ParticipationStatus::FINISHED === $participation->getParticipationStatus()) {
                $scores[] = $participation->getScore();
            }
        }
        $compete->setCrewScore([] === $scores ? 0 : (int) round(array_sum($scores) * $compete->getHunt()->getNbMaxParticipants() / count($scores)));
        save($compete);
    }

    /**
     * retrouve la chasse d'une énigme connue et toutes ses énigmes, triées par ordre.
     *
     * @return array{0: Hunt, 1: list<Riddle>}
     */
    private function huntOf(string $riddleTitle): array
    {
        $riddle = RiddleFactory::repository()->findOneBy(['title' => $riddleTitle]) ?? throw new \Exception(sprintf('énigme "%s" introuvable', $riddleTitle));
        $hunt = $riddle->getHunt();

        return [$hunt, $this->riddlesOf($hunt)];
    }

    /**
     * @return list<Riddle> énigmes de la chasse, triées par ordre
     */
    private function riddlesOf(Hunt $hunt): array
    {
        return RiddleFactory::repository()->findBy(['hunt' => $hunt], ['riddleOrder' => 'ASC']);
    }

    /**
     * crée une participation et les lignes PLAY associées.
     *
     * @param list<Riddle>                $riddles            énigmes de la chasse, dans l'ordre du parcours
     * @param list<array{0: int, 1: int}> $plays              [attempts, riddleTime en secondes] par énigme validée
     * @param ?\DateTimeImmutable         $lastTimeCheckpoint début du segment de temps en cours
     */
    private function participate(User $user, Hunt $hunt, array $riddles, ParticipationStatus $status, array $plays, ?\DateTimeImmutable $lastTimeCheckpoint = null): Participate
    {
        $time = 0;
        $malus = 0;
        foreach ($plays as $i => [$attempts, $riddleTime]) {
            $riddle = $riddles[$i];
            if (!$riddle->hasPenalty()) {
                $attempts = 1;
            }
            $riddleMalus = ($attempts - 1) * $riddle->getMalus();
            PlayFactory::createOne([
                'participant' => $user,
                'riddle' => $riddle,
                'attempts' => $attempts,
                'riddleTime' => $riddleTime,
                'riddleMalus' => $riddleMalus,
            ]);
            $time += $riddleTime;
            $malus += $riddleMalus;
        }

        return ParticipateFactory::createOne([
            'participant' => $user,
            'hunt' => $hunt,
            'participationStatus' => $status,
            'currentRiddle' => ParticipationStatus::FINISHED === $status ? \count($riddles) : \count($plays) + 1,
            'currentTime' => $time,
            'currentMalus' => $malus,
            'score' => $time + $malus,
            'lastTimeCheckpoint' => $lastTimeCheckpoint,
        ]);
    }
}
