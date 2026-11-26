<?php

namespace App\Tests\Performance;

use App\Entity\Team;
use App\Entity\User;
use App\Factory\BelongFactory;
use App\Factory\CompeteFactory;
use App\Factory\HuntFactory;
use App\Factory\ParticipateFactory;
use App\Factory\RiddleFactory;
use App\Factory\TeamFactory;
use App\Factory\UserFactory;
use Doctrine\Bundle\DoctrineBundle\DataCollector\DoctrineDataCollector;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

class PageQueryCountTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function designerPages(): iterable
    {
        yield 'studio hunts' => ['/studio/hunts'];
        yield 'studio riddles tab' => ['/studio/riddles'];
        yield 'studio teams' => ['/studio/teams'];
        yield 'profile' => ['/profile'];
    }

    #[DataProvider('designerPages')]
    public function testDesignerPageRunsTheSameNumberOfQueriesWhateverTheNumberOfRows(string $url): void
    {
        $designer = UserFactory::new()->designer()->create();
        $team = $this->teamOf($designer);
        $this->addHunts($team, 2);
        $before = $this->countQueries($designer, $url);

        $this->addHunts($team, 3);
        BelongFactory::createMany(2, fn () => ['team' => $team, 'participant' => UserFactory::new()]);
        $this->addHunts($this->teamOf($designer), 2);
        $after = $this->countQueries($designer, $url);

        $this->assertSame($before, $after);
    }

    public function testAdminParticipationsRunTheSameNumberOfQueriesWhateverTheNumberOfRows(): void
    {
        $admin = UserFactory::createOne(['roles' => ['ROLE_ADMIN']]);
        ParticipateFactory::createMany(2);
        $before = $this->countQueries($admin, '/admin/participations');

        ParticipateFactory::createMany(5);
        $after = $this->countQueries($admin, '/admin/participations');

        $this->assertSame($before, $after);
    }

    private function teamOf(User $designer): Team
    {
        $team = TeamFactory::createOne(['founder' => $designer]);
        BelongFactory::createOne(['team' => $team, 'participant' => $designer]);

        return $team;
    }

    private function addHunts(Team $team, int $count): void
    {
        for ($i = 0; $i < $count; ++$i) {
            $hunt = HuntFactory::createOne(['team' => $team]);
            RiddleFactory::createOne(['hunt' => $hunt, 'riddleOrder' => 1]);
            RiddleFactory::createOne(['hunt' => $hunt, 'riddleOrder' => 2]);
            ParticipateFactory::createOne(['hunt' => $hunt, 'participant' => UserFactory::new()]);
            CompeteFactory::createOne(['hunt' => $hunt]);
        }
    }

    private function countQueries(User $user, string $url): int
    {
        $this->client->loginUser($user);
        $this->client->request('GET', '/login');
        $this->client->enableProfiler();
        $this->client->request('GET', $url);
        $this->assertResponseIsSuccessful();

        $profile = $this->client->getProfile();
        $this->assertNotFalse($profile);
        $collector = $profile->getCollector('db');
        $this->assertInstanceOf(DoctrineDataCollector::class, $collector);

        return $collector->getQueryCount();
    }
}
