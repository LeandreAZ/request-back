<?php

namespace App\Tests\Studio;

use App\Entity\Team;
use App\Entity\User;
use App\Factory\BelongFactory;
use App\Factory\TeamFactory;
use App\Factory\UserFactory;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

/**
 * Outils communs aux tests de l'espace concepteur.
 */
abstract class StudioTestCase extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    protected KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
    }

    protected function designer(string $email = 'contributor@example.test'): User
    {
        return UserFactory::new()->designer()->create(['email' => $email]);
    }

    /**
     * crée une équipe dont les utilisateurs donnés sont membres (le premier est fondateur).
     */
    protected function teamOf(string $label, User ...$members): Team
    {
        $team = TeamFactory::createOne(['label' => $label, 'founder' => $members[0]]);
        foreach ($members as $member) {
            BelongFactory::createOne(['team' => $team, 'participant' => $member]);
        }

        return $team;
    }

    protected function loginAs(User $user): void
    {
        $this->client->loginUser($user);
    }
}
