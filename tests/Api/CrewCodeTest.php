<?php

namespace App\Tests\Api;

use App\Entity\Hunt;
use App\Entity\User;
use App\Factory\CompeteFactory;
use App\Factory\CrewFactory;
use App\Factory\HuntFactory;
use App\Factory\JoinFactory;
use App\Factory\UserFactory;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

class CrewCodeTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;
    private Hunt $hunt;
    private User $founder;
    private User $member;
    private User $outsider;

    private const string CODE = 'CrewQuest2026!';

    /**
     * @throws \Throwable
     */
    protected function setUp(): void
    {
        $this->client = static::createClient();

        $this->hunt = HuntFactory::new()->team()->create([
            'available' => true,
            'dateStart' => new \DateTimeImmutable('-1 day'),
            'dateEnd' => new \DateTimeImmutable('+1 day'),
        ]);

        $this->founder = UserFactory::createOne();
        $this->member = UserFactory::createOne();
        $this->outsider = UserFactory::createOne();

        $crew = CrewFactory::createOne([
            'label' => 'Les Renards',
            'founder' => $this->founder,
            'password' => self::CODE,
        ]);

        JoinFactory::createOne([
            'crew' => $crew,
            'participant' => $this->founder,
        ]);

        JoinFactory::createOne([
            'crew' => $crew,
            'participant' => $this->member,
        ]);

        CompeteFactory::createOne([
            'crew' => $crew,
            'hunt' => $this->hunt,
        ]);
    }

    /**
     * @throws \JsonException
     */
    public function testFounderCanSeeCrewCode(): void
    {
        $crew = $this->get('/crew', $this->founder);

        $this->assertSame(self::CODE, $crew['code']);
    }

    /**
     * @throws \JsonException
     */
    public function testMemberCanSeeCrewCode(): void
    {
        $crew = $this->get('/crew', $this->member);

        $this->assertSame(self::CODE, $crew['code']);
    }

    /**
     * @throws \JsonException
     */
    public function testCrewListNeverExposesCodes(): void
    {
        foreach ([$this->founder, $this->member, $this->outsider] as $viewer) {
            $crews = $this->get('/crews', $viewer);

            foreach ($crews['member'] as $crew) {
                $this->assertNull($crew['code'] ?? null);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function get(string $path, User $viewer): array
    {
        $this->client->request(
            'POST',
            '/api/login',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode([
                'email' => $viewer->getEmail(),
                'password' => UserFactory::DEFAULT_PASSWORD,
            ], \JSON_THROW_ON_ERROR),
        );

        $this->assertResponseIsSuccessful();

        $token = json_decode(
            (string) $this->client->getResponse()->getContent(),
            true,
            flags: \JSON_THROW_ON_ERROR,
        )['token'];

        $this->client->request(
            'GET',
            '/api/hunts/'.$this->hunt->getId().$path,
            server: [
                'HTTP_ACCEPT' => 'application/ld+json',
                'HTTP_AUTHORIZATION' => 'Bearer '.$token,
            ],
        );

        $this->assertResponseIsSuccessful();

        return json_decode(
            (string) $this->client->getResponse()->getContent(),
            true,
            flags: \JSON_THROW_ON_ERROR,
        );
    }
}
