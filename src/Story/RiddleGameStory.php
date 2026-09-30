<?php

namespace App\Story;

use App\Enum\HuntDifficulty;
use App\Enum\RiddleDifficulty;
use App\Enum\RiddleType;
use App\Factory\ChoiceFactory;
use App\Factory\HuntFactory;
use App\Factory\RiddleFactory;
use App\Factory\TeamFactory;
use Zenstruck\Foundry\Story;

use function Zenstruck\Foundry\faker;

final class RiddleGameStory extends Story
{
    public function build(): void
    {
        $this->buildNonFakeData();
        $this->buildFakeData();
    }

    private function buildNonFakeData(): void
    {
        $team1 = TeamFactory::new()->create([
            'label' => 'les aigles',
        ]);

        $team2 = TeamFactory::new()->create([
            'label' => 'les renards',
        ]);

        // création des chasses
        $hunt1 = HuntFactory::new()->create([
            'label' => 'Chasse du bâtiment M',
            'description' => 'Parcours en quatre étapes dans le bâtiment M',
            'difficulty' => HuntDifficulty::MEDIUM,
            'duration' => 45,
            'dateStart' => new \DateTimeImmutable('2026-09-15 08:00:00'),
            'dateEnd' => new \DateTimeImmutable('2026-12-19 18:00:00'),
            'available' => 1,
            'image' => '/images/hunts/1.jpg',
            'team' => $team1,
        ]);

        $hunt2 = HuntFactory::new()->create([
            'label' => 'Parcours Croix-Rouge',
            'description' => 'Découverte du campus Croix-Rouge',
            'difficulty' => HuntDifficulty::EASY,
            'duration' => 20,
            'dateStart' => new \DateTimeImmutable('2026-09-10 08:00:00'),
            'dateEnd' => new \DateTimeImmutable('2026-10-31 18:00:00'),
            'available' => 1,
            'image' => '/images/hunts/2.jpg',
            'team' => $team2,
        ]);

        $hunt3 = HuntFactory::new()->create([
            'label' => 'chasse de Noël',
            'description' => 'Parcours festif en cours de conception',
            'difficulty' => HuntDifficulty::HARD,
            'duration' => 60,
            'dateStart' => new \DateTimeImmutable('2026-12-01 08:00:00'),
            'dateEnd' => new \DateTimeImmutable('2026-12-20 18:00:00'),
            'available' => 0,
            'image' => null,
            'team' => $team1,
        ]);

        RiddleFactory::new()->create([
            'hunt' => $hunt1,
            'title' => 'Le repas de midi',
            'type' => RiddleType::TEXT,
            'riddleorder' => 1,
            'malus' => 30,
            'locationText' => 'Là où on mange le midi.',
            'locationImage' => null,
            'latitude' => null,
            'longitude' => null,
            'solution' => 'cafeteria',
            'difficulty' => RiddleDifficulty::EASY,
        ]);

        $riddle2 = RiddleFactory::new()->create([
            'hunt' => $hunt1,
            'title' => 'La bonne porte',
            'type' => RiddleType::MULTIPLE_CHOICE,
            'riddleorder' => 2,
            'malus' => 20,
            'locationText' => 'Couloir du premier étage.',
            'locationImage' => '/images/riddles/2.jpg',
            'latitude' => null,
            'longitude' => null,
            'solution' => null,
            'difficulty' => RiddleDifficulty::intermediate,
        ]);

        RiddleFactory::new()->create([
            'hunt' => $hunt1,
            'title' => 'Le code caché',
            'type' => RiddleType::QR_CODE,
            'riddleorder' => 3,
            'malus' => 15,
            'locationText' => "Hall d'entrée du bâtiment M.",
            'locationImage' => null,
            'latitude' => null,
            'longitude' => null,
            'solution' => 'RQ-M-2026-03',
            'difficulty' => RiddleDifficulty::HARD,
        ]);

        RiddleFactory::new()->create([
            'hunt' => $hunt1,
            'title' => 'Le point de rendez-vous',
            'type' => RiddleType::GPS,
            'riddleorder' => 4,
            'malus' => 60,
            'locationText' => "Parvis devant l'amphithéâtre.",
            'locationImage' => null,
            'latitude' => 49.243100,
            'longitude' => 4.062900,
            'solution' => null,
            'difficulty' => RiddleDifficulty::EASY,
        ]);

        RiddleFactory::new()->create([
            'hunt' => $hunt2,
            'title' => 'La bibliothèque',
            'type' => RiddleType::TEXT,
            'riddleorder' => 1,
            'malus' => 30,
            'locationText' => 'Bâtiment principal.',
            'locationImage' => null,
            'latitude' => null,
            'longitude' => null,
            'solution' => 'robert de sorbon',
            'difficulty' => RiddleDifficulty::intermediate,
        ]);

        RiddleFactory::new()->create([
            'hunt' => $hunt2,
            'title' => 'Le lieu de départ',
            'type' => RiddleType::GPS,
            'riddleorder' => 2,
            'malus' => 45,
            'locationText' => 'Entrée du campus Croix-Rouge.',
            'locationImage' => null,
            'latitude' => 49.239800,
            'longitude' => 4.014500,
            'solution' => null,
            'difficulty' => RiddleDifficulty::EASY,
        ]);

        ChoiceFactory::new()->create([
            'label' => 'Rouge',
            'isCorrect' => 0,
            'riddleId' => $riddle2,
        ]);

        ChoiceFactory::new()->create([
            'label' => 'Vert',
            'isCorrect' => 1,
            'riddleId' => $riddle2,
        ]);

        ChoiceFactory::new()->create([
            'label' => 'Bleu',
            'isCorrect' => 0,
            'riddleId' => $riddle2,
        ]);

        ChoiceFactory::new()->create([
            'label' => 'Grise',
            'isCorrect' => 0,
            'riddleId' => $riddle2,
        ]);
    }

    private function buildFakeData(): void
    {
        foreach (UserTeamHuntStory::getPool('fakeHunts') as $hunt) {
            $count = faker()->numberBetween(3, 5);

            for ($order = 1; $order <= $count; ++$order) {
                $riddle = RiddleFactory::createOne([
                    'hunt' => $hunt,
                    'riddleOrder' => $order,
                ]);

                if (RiddleType::MULTIPLE_CHOICE === $riddle->getType()) {
                    ChoiceFactory::createOne(['riddleId' => $riddle, 'isCorrect' => true]);
                    ChoiceFactory::createMany(3, ['riddleId' => $riddle, 'isCorrect' => false]);
                }
            }
        }
    }
}
