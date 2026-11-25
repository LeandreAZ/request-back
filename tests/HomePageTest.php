<?php

namespace App\Tests;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class HomePageTest extends WebTestCase
{
    public function testHomeRedirectsToTheStudioHunts(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        $this->assertResponseRedirects('/studio/hunts');
    }

    public function testTheOldHuntPagesNoLongerExist(): void
    {
        $client = static::createClient();

        $client->request('GET', '/hunt');
        $this->assertResponseStatusCodeSame(404);

        $client->request('GET', '/hunt/1');
        $this->assertResponseStatusCodeSame(404);
    }
}
