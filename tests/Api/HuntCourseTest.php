<?php

namespace App\Tests\Api;

use App\Entity\Hunt;
use App\Enum\RiddleType;
use App\Factory\HuntFactory;
use App\Factory\ParticipateFactory;
use App\Factory\RiddleFactory;
use App\Factory\UserFactory;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

class HuntCourseTest extends WebTestCase
{
    use ClockSensitiveTrait;
    use Factories;
    use ResetDatabase;

    private const string EMAIL = 'contributor@example.test';
    private const int MALUS = 30;

    private KernelBrowser $client;
    private ClockInterface $clock;
    private Hunt $hunt;
    private string $token;

    /**
     * @throws \DateMalformedStringException
     * @throws \JsonException
     */
    public function testStartRunsTheFirstRiddle(): void
    {
        $this->prepareHunt();

        $participation = $this->join();

        $this->assertSame(201, $this->responseStatus());
        $this->assertSame('in_progress', $participation['participationStatus']);
        $this->assertSame(1, $participation['currentRiddle']);
        $this->assertTrue($participation['riddleRunning']);
    }

    /**
     * @throws \DateMalformedStringException
     * @throws \JsonException
     */
    public function testSecondStartDoesNotCreateAnotherParticipation(): void
    {
        $this->prepareHunt();
        $this->join();

        $this->join();

        $this->assertSame(409, $this->responseStatus());
        $this->assertSame(1, ParticipateFactory::repository()->count(['hunt' => $this->hunt]));
    }

    /**
     * @throws \DateMalformedStringException
     * @throws \JsonException
     */
    public function testNextRiddleIsRefusedWhileTheRiddleRuns(): void
    {
        $this->prepareHunt();
        $this->join();

        $this->nextRiddle();

        $this->assertSame(409, $this->responseStatus());
    }

    /**
     * @throws \DateMalformedStringException
     * @throws \JsonException
     */
    public function testNextRiddleStartsAfterARightAnswer(): void
    {
        $this->prepareHunt();
        $this->join();

        $result = $this->answer('un');
        $this->assertTrue($result['correct']);
        $this->assertSame(2, $result['currentRiddle']);
        $this->assertFalse($this->participation()['riddleRunning']);

        $participation = $this->nextRiddle();

        $this->assertSame(200, $this->responseStatus());
        $this->assertTrue($participation['riddleRunning']);
    }

    /**
     * @throws \DateMalformedStringException
     * @throws \JsonException
     */
    public function testPauseIsRefusedWhileTheRiddleRuns(): void
    {
        $this->prepareHunt();
        $this->join();

        $this->changeStatus('paused');

        $this->assertSame(409, $this->responseStatus());
    }

    /**
     * @throws \DateMalformedStringException
     * @throws \JsonException
     */
    public function testTimeStopsDuringThePause(): void
    {
        $this->prepareHunt();
        $this->join();
        $this->wait(20);
        $this->answer('un');

        $this->changeStatus('paused');
        $this->assertSame(200, $this->responseStatus());
        $this->wait(300);

        $participation = $this->participation();
        $this->assertSame('paused', $participation['participationStatus']);
        $this->assertSame(20, $participation['elapsedTime']);

        $this->nextRiddle();
        $this->assertSame(409, $this->responseStatus());
    }

    /**
     * @throws \DateMalformedStringException
     * @throws \JsonException
     */
    public function testTimeGoesOnAfterTheResume(): void
    {
        $this->prepareHunt();
        $this->join();
        $this->wait(20);
        $this->answer('un');
        $this->changeStatus('paused');
        $this->wait(300);

        $this->changeStatus('in_progress');
        $this->assertSame(200, $this->responseStatus());
        $this->nextRiddle();
        $this->wait(15);

        $this->assertSame(35, $this->participation()['elapsedTime']);
    }

    /**
     * @throws \DateMalformedStringException
     * @throws \JsonException
     */
    public function testElapsedTimeIsRightAfterAReload(): void
    {
        $this->prepareHunt();
        $this->join();

        $this->wait(42);
        $participation = $this->participation();

        $this->assertSame(42, $participation['elapsedTime']);
        $this->assertSame(0, $participation['currentTime']);
    }

    /**
     * @throws \DateMalformedStringException
     * @throws \JsonException
     */
    public function testLastRightAnswerFinishesTheHunt(): void
    {
        $this->prepareHunt();
        $this->join();
        $this->wait(10);
        $this->answer('faux');
        $this->answer('un');
        $this->nextRiddle();
        $this->wait(20);

        $result = $this->answer('deux');

        $this->assertTrue($result['correct']);
        $this->assertSame('finished', $result['participationStatus']);
        $this->assertSame(30, $result['currentTime']);
        $this->assertSame(self::MALUS, $result['currentMalus']);
        $this->assertSame(30 + self::MALUS, $result['score']);
        $this->assertSame('finished', $this->participation()['participationStatus']);
    }

    /**
     * @throws \DateMalformedStringException
     * @throws \JsonException
     */
    private function prepareHunt(): void
    {
        $this->clock = self::mockTime();
        $this->client = static::createClient();

        $this->hunt = HuntFactory::createOne([
            'isIndividual' => true,
            'available' => true,
            'dateStart' => $this->clock->now()->modify('-1 day'),
            'dateEnd' => $this->clock->now()->modify('+1 day'),
            'duration' => 30 * 60,
        ]);
        $this->createRiddle(1, 'un');
        $this->createRiddle(2, 'deux');

        UserFactory::createOne(['email' => self::EMAIL]);
        $this->login();
    }

    private function createRiddle(int $order, string $solution): void
    {
        RiddleFactory::createOne([
            'hunt' => $this->hunt,
            'riddleOrder' => $order,
            'type' => RiddleType::TEXT,
            'solution' => $solution,
            'malus' => self::MALUS,
            'latitude' => null,
            'longitude' => null,
        ]);
    }

    /**
     * @throws \JsonException
     */
    private function login(): void
    {
        $this->client->request('POST', '/api/login', server: ['CONTENT_TYPE' => 'application/json'], content: json_encode([
            'email' => self::EMAIL,
            'password' => UserFactory::DEFAULT_PASSWORD,
        ], \JSON_THROW_ON_ERROR));

        $this->token = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR)['token'];
    }

    /**
     * @return array<string, mixed>
     */
    private function join(): array
    {
        return $this->send('POST', '/participation', '{}');
    }

    /**
     * @return array<string, mixed>
     */
    private function nextRiddle(): array
    {
        return $this->send('POST', '/next-riddle');
    }

    /**
     * @return array<string, mixed>
     *
     * @throws \JsonException
     */
    private function answer(string $answer): array
    {
        return $this->send('POST', '/answer', json_encode(['answer' => $answer], \JSON_THROW_ON_ERROR));
    }

    /**
     * @return array<string, mixed>
     *
     * @throws \JsonException
     */
    private function changeStatus(string $status): array
    {
        return $this->send('PATCH', '/participation', json_encode(['participationStatus' => $status], \JSON_THROW_ON_ERROR));
    }

    /**
     * @return array<string, mixed>
     */
    private function participation(): array
    {
        return $this->send('GET', '/participation');
    }

    private function wait(int $seconds): void
    {
        $this->clock->sleep($seconds);
    }

    private function responseStatus(): int
    {
        return $this->client->getResponse()->getStatusCode();
    }

    /**
     * @return array<string, mixed>
     */
    private function send(string $method, string $path, ?string $content = null): array
    {
        $contentType = 'application/ld+json';
        if ('PATCH' === $method) {
            $contentType = 'application/merge-patch+json';
        }

        $this->client->request($method, '/api/hunts/'.$this->hunt->getId().$path, server: [
            'CONTENT_TYPE' => $contentType,
            'HTTP_ACCEPT' => 'application/ld+json',
            'HTTP_AUTHORIZATION' => 'Bearer '.$this->token,
        ], content: $content);

        return json_decode((string) $this->client->getResponse()->getContent(), true) ?? [];
    }
}
