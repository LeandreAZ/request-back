<?php

namespace App\DataFixtures;

use App\Story\GameProgressStory;
use App\Story\RiddleGameStory;
use App\Story\UserTeamHuntStory;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        UserTeamHuntStory::load();
        RiddleGameStory::load();
        GameProgressStory::load();
    }
}
