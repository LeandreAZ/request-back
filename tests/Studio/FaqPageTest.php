<?php

namespace App\Tests\Studio;

use App\Factory\UserFactory;
use App\Faq\DesignerFaq;

/**
 * Page FAQ des concepteurs : ouverte à tous, dans le style du Studio, et reliée depuis la navigation.
 */
class FaqPageTest extends StudioTestCase
{
    public function testVisitorReadsEveryQuestionOfTheFaq(): void
    {
        $crawler = $this->client->request('GET', '/faq');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('.studio-title', 'Questions fréquentes');

        $questions = array_merge(...array_map(fn (array $theme) => $theme['entries'], DesignerFaq::THEMES));
        $this->assertCount(\count(DesignerFaq::THEMES), $crawler->filter('.studio-faq-theme'));
        $this->assertCount(\count($questions), $crawler->filter('details.studio-faq-item > summary'));
        $this->assertSelectorTextContains('.studio-faq', $questions[0]['question']);
    }

    public function testVisitorDoesNotSeeTheDesignerMenu(): void
    {
        $this->client->request('GET', '/faq');

        $this->assertSelectorNotExists('.studio-tabs');
        $this->assertSelectorNotExists('.studio-avatar');
        $this->assertSelectorTextNotContains('.studio-breadcrumb', 'Espace concepteur');
        $this->assertSelectorExists('.studio-topbar a[href="/login"]');
    }

    public function testPlayerReadsTheFaqWithoutTheDesignerMenu(): void
    {
        $this->loginAs(UserFactory::createOne(['roles' => ['ROLE_USER']]));
        $this->client->request('GET', '/faq');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorNotExists('.studio-tabs');
        $this->assertSelectorExists('.studio-avatar');
    }

    public function testDesignerKeepsTheStudioTabsOnTheFaq(): void
    {
        $this->loginAs($this->designer());
        $this->client->request('GET', '/faq');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('.studio-tabs');
    }

    public function testStudioPagesLinkToTheFaq(): void
    {
        $me = $this->designer();
        $this->teamOf('Équipe Bâtiment M', $me);
        $this->loginAs($me);

        $crawler = $this->client->request('GET', '/studio/teams');

        $this->assertCount(1, $crawler->filter('.studio-topbar a[href="/faq"]'));
        $this->assertCount(1, $crawler->filter('.studio-footer a[href="/faq"]'));
    }

    public function testPublicNavigationAndFooterLeadToTheFaq(): void
    {
        $crawler = $this->client->request('GET', '/login');

        $this->assertResponseIsSuccessful();
        $this->assertSame('/faq', $crawler->filter('.request-navbar')->selectLink('FAQ')->attr('href'));
        $this->assertSame('/faq', $crawler->filter('.request-footer')->selectLink('FAQ')->attr('href'));
        $this->assertSelectorTextNotContains('body', 'Comment ça marche');
    }
}
