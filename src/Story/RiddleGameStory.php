<?php

namespace App\Story;

use App\Enum\RiddleDifficulty;
use App\Enum\RiddleType;
use App\Factory\ChoiceFactory;
use App\Factory\RiddleFactory;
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
        $huntM = UserTeamHuntStory::get('huntM');
        $huntCroixRouge = UserTeamHuntStory::get('huntCroixRouge');
        $huntCentreVille = UserTeamHuntStory::get('huntCentreVille');

        RiddleFactory::new()->create([
            'hunt' => $huntM,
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
            'hunt' => $huntM,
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
            'hunt' => $huntM,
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
            'hunt' => $huntM,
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
            'hunt' => $huntCroixRouge,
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
            'hunt' => $huntCroixRouge,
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

        RiddleFactory::new()->create([
            'hunt' => $huntCentreVille,
            'title' => 'La place piétonne',
            'type' => RiddleType::GPS,
            'riddleorder' => 1,
            'malus' => 30,
            'locationText' => 'Près de la fontaine de la place d\'Erlon.',
            'locationImage' => null,
            'latitude' => 49.255900,
            'longitude' => 4.029300,
            'solution' => null,
            'difficulty' => RiddleDifficulty::EASY,
        ]);

        $riddle8 = RiddleFactory::new()->create([
            'hunt' => $huntCentreVille,
            'title' => 'La rivière de la ville',
            'type' => RiddleType::MULTIPLE_CHOICE,
            'riddleorder' => 2,
            'malus' => 20,
            'locationText' => 'Quelle rivière traverse Reims ?',
            'locationImage' => null,
            'latitude' => null,
            'longitude' => null,
            'solution' => null,
            'difficulty' => RiddleDifficulty::intermediate,
        ]);

        RiddleFactory::new()->create([
            'hunt' => $huntCentreVille,
            'title' => 'Le sacre des rois',
            'type' => RiddleType::TEXT,
            'riddleorder' => 3,
            'malus' => 40,
            'locationText' => 'Monument où les rois de France étaient couronnés.',
            'locationImage' => null,
            'latitude' => null,
            'longitude' => null,
            'solution' => 'cathedrale',
            'difficulty' => RiddleDifficulty::HARD,
        ]);

        foreach (['La Vesle' => 1, 'La Marne' => 0, 'La Seine' => 0, 'L\'Aisne' => 0] as $label => $isCorrect) {
            ChoiceFactory::new()->create([
                'label' => $label,
                'isCorrect' => $isCorrect,
                'riddleId' => $riddle8,
            ]);
        }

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
            // nouvelle chasse : toutes les énigmes du catalogue redeviennent disponibles
            RiddleFactory::resetCatalogDraw();

            for ($order = 1; $order <= $count; ++$order) {
                $riddle = RiddleFactory::createOne([
                    'hunt' => $hunt,
                    'riddleOrder' => $order,
                ]);

                if (RiddleType::MULTIPLE_CHOICE === $riddle->getType()) {
                    [$correct, $wrongs] = RiddleFactory::choicesOf($riddle->getTitle());
                    ChoiceFactory::createOne(['riddleId' => $riddle, 'label' => $correct, 'isCorrect' => true]);
                    foreach ($wrongs as $wrong) {
                        ChoiceFactory::createOne(['riddleId' => $riddle, 'label' => $wrong, 'isCorrect' => false]);
                    }
                }
            }

            // la description annonce le vrai nombre d'étapes, connu seulement ici
            $hunt->setDescription(sprintf('%s, en %d étapes.', rtrim($hunt->getDescription() ?? '', '.'), $count));
        }
    }
}
