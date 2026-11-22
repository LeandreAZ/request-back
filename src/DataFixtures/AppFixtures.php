<?php

namespace App\DataFixtures;

use App\Entity\Riddle;
use App\Enum\RiddleType;
use App\Service\QrCodeManager;
use App\Story\GameProgressStory;
use App\Story\RiddleGameStory;
use App\Story\UserTeamHuntStory;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    public function __construct(
        private readonly QrCodeManager $qrCodeManager,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        UserTeamHuntStory::load();
        RiddleGameStory::load();
        GameProgressStory::load();

        $this->qrCodeManager->removeAll();
        foreach ($manager->getRepository(Riddle::class)->findBy(['type' => RiddleType::QR_CODE]) as $riddle) {
            $this->qrCodeManager->sync($riddle);
        }
        $manager->flush();
    }
}
