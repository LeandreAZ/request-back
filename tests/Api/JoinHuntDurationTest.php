<?php

namespace App\Tests\Api;

use App\Factory\HuntFactory;
use App\Factory\RiddleFactory;
use App\Factory\UserFactory;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

/**
 * La durée d'une chasse est en secondes : on refuse de démarrer une chasse qu'on n'aurait pas le temps de finir.
 */
class JoinHuntDurationTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    public function testRefusedWhenTheHuntEndsBeforeItsDuration(): void
    {
        [$status, $detail] = $this->joinHuntEndingIn(30, durationSeconds: 45 * 60);

        $this->assertSame(422, $status);
        $this->assertStringContainsString('se termine trop tôt', $detail);
    }

    public function testAcceptedWhenThereIsEnoughTime(): void
    {
        [$status] = $this->joinHuntEndingIn(30, durationSeconds: 20 * 60);

        $this->assertSame(201, $status);
    }

    /**
     * @return array{int, string} code HTTP et message d'erreur éventuel
     */
    private function joinHuntEndingIn(int $minutes, int $durationSeconds): array
    {
        $client = static::createClient();
        $hunt = HuntFactory::createOne([
            'isIndividual' => true,
            'available' => true,
            'dateStart' => new \DateTimeImmutable('-1 day'),
            'dateEnd' => new \DateTimeImmutable(\sprintf('+%d minutes', $minutes)),
            'duration' => $durationSeconds,
        ]);
        RiddleFactory::createOne(['hunt' => $hunt, 'riddleOrder' => 1]);
        UserFactory::createOne(['email' => 'contributor@example.test']);

        $client->request('POST', '/api/login', server: ['CONTENT_TYPE' => 'application/json'], content: json_encode([
            'email' => 'contributor@example.test',
            'password' => UserFactory::DEFAULT_PASSWORD,
        ], \JSON_THROW_ON_ERROR));
        $token = json_decode((string) $client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR)['token'];

        $client->request('POST', '/api/hunts/'.$hunt->getId().'/participation', server: [
            'CONTENT_TYPE' => 'application/ld+json',
            'HTTP_ACCEPT' => 'application/ld+json',
            'HTTP_AUTHORIZATION' => 'Bearer '.$token,
        ], content: '{}');

        $response = json_decode((string) $client->getResponse()->getContent(), true) ?? [];

        return [$client->getResponse()->getStatusCode(), (string) ($response['detail'] ?? '')];
    }
}
