<?php

namespace App\Story;

use App\Entity\Hunt;
use App\Entity\Riddle;
use App\Entity\User;
use App\Enum\ParticipationStatus;
use App\Factory\ParticipateFactory;
use App\Factory\PlayFactory;
use App\Factory\RiddleFactory;
use App\Factory\UserFactory;
use Zenstruck\Foundry\Story;

use function Zenstruck\Foundry\faker;

/**
 * progression des joueurs : participate
 * et play.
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
            [3, 210],
            [1, 120],
        ]);
        $this->participate($thomas, $huntCroixRouge, $riddlesCR, ParticipationStatus::PAUSED, [
            [1, 150],
        ]);
        $this->participate($emma, $huntCroixRouge, $riddlesCR, ParticipationStatus::FINISHED, [
            [1, 110],
            [2, 180],
        ]);
        $this->participate($lucas, $huntCroixRouge, $riddlesCR, ParticipationStatus::FINISHED, [
            [1, 70],
            [1, 130],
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
        $riddles = RiddleFactory::repository()->findBy(['hunt' => $hunt], ['riddleOrder' => 'ASC']);

        return [$hunt, $riddles];
    }

    /**
     * crée une participation et les lignes PLAY associées.
     *
     * @param list<Riddle>                $riddles            énigmes de la chasse, dans l'ordre du parcours
     * @param list<array{0: int, 1: int}> $plays              [attempts, riddleTime en secondes] par énigme validée
     * @param ?\DateTimeImmutable         $lastTimeCheckpoint début du segment de temps en cours
     */
    private function participate(User $user, Hunt $hunt, array $riddles, ParticipationStatus $status, array $plays, ?\DateTimeImmutable $lastTimeCheckpoint = null): void
    {
        $time = 0;
        $malus = 0;
        foreach ($plays as $i => [$attempts, $riddleTime]) {
            $riddle = $riddles[$i];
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

        ParticipateFactory::createOne([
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
