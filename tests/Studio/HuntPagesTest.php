<?php

namespace App\Tests\Studio;

use App\Entity\Hunt;
use App\Entity\Team;
use App\Entity\User;
use App\Factory\HuntFactory;
use App\Factory\ParticipateFactory;
use App\Factory\UserFactory;

/**
 * Chasses de l'équipe active : liste, création, modification, publication et suppression.
 */
class HuntPagesTest extends StudioTestCase
{
    private User $me;
    private Team $myTeam;

    protected function setUp(): void
    {
        parent::setUp();
        $this->me = $this->designer();
        $this->myTeam = $this->teamOf('Équipe Bâtiment M', $this->me);
        $this->loginAs($this->me);
    }

    public function testListShowsOnlyTheHuntsOfTheActiveTeam(): void
    {
        HuntFactory::createOne(['label' => 'Ma chasse', 'team' => $this->myTeam]);
        HuntFactory::createOne(['label' => 'Chasse des autres', 'team' => $this->teamOf('Autre équipe', $this->designer('contributor@example.test'))]);

        $this->client->request('GET', '/studio/hunts');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Équipe Bâtiment M');
        $this->assertSelectorTextContains('.studio-grid', 'Ma chasse');
        $this->assertSelectorTextNotContains('.studio-grid', 'Chasse des autres');
    }

    public function testCreatedHuntBelongsToTheActiveTeamWithDurationInSeconds(): void
    {
        $this->client->request('GET', '/studio/hunts/new');
        $this->client->submitForm('Créer la chasse', [
            'hunt[label]' => 'Chasse du bâtiment M',
            'hunt[difficulty]' => 'medium',
            'hunt[duration][hours]' => '1',
            'hunt[duration][minutes]' => '30',
            'hunt[isIndividual]' => '0',
            'hunt[nbMaxParticipants]' => '4',
            'hunt[dateStart]' => '2026-11-02T09:00',
            'hunt[dateEnd]' => '2026-11-30T18:00',
            'hunt[accessCode]' => 'Secret2026!',
        ]);

        $this->assertResponseRedirects('/studio/hunts');
        $hunt = HuntFactory::repository()->findOneBy(['label' => 'Chasse du bâtiment M']);
        $this->assertNotNull($hunt);
        $this->assertSame($this->myTeam->getId(), $hunt->getTeam()?->getId());
        $this->assertSame(5400, $hunt->getDuration());
        $this->assertFalse($hunt->getIsIndividual());
        $this->assertSame(4, $hunt->getNbMaxParticipants());
        $this->assertFalse($hunt->isAvailable());
        $this->assertTrue(password_verify('Secret2026!', (string) $hunt->getPassword()));
        $this->assertEquals(new \DateTimeImmutable('2026-11-02 09:00'), $hunt->getDateStart());
    }

    public function testInvalidHuntIsRefused(): void
    {
        $this->client->request('GET', '/studio/hunts/new');
        $this->client->submitForm('Créer la chasse', [
            'hunt[label]' => '',
            'hunt[nbMaxParticipants]' => '0',
            'hunt[dateStart]' => '2026-11-30T09:00',
            'hunt[dateEnd]' => '2026-11-02T18:00',
        ]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('form', 'La date de fin doit être postérieure');
        $this->assertSame(0, HuntFactory::repository()->count([]));
    }

    public function testEditingKeepsTheAccessCodeWhenLeftEmpty(): void
    {
        $hunt = $this->hunt(['password' => 'Secret2026!']);
        $hash = $hunt->getPassword();

        $this->client->request('GET', '/studio/hunts/'.$hunt->getId().'/edit');
        $this->client->submitForm('Enregistrer les modifications', ['hunt[label]' => 'Nouveau nom']);

        $this->assertResponseRedirects('/studio/hunts');
        $hunt = HuntFactory::repository()->find($hunt->getId());
        $this->assertSame('Nouveau nom', $hunt->getLabel());
        $this->assertSame($hash, $hunt->getPassword());
    }

    public function testPublishAndUnpublish(): void
    {
        $hunt = $this->hunt(['available' => false]);

        $this->client->request('GET', '/studio/hunts');
        $this->client->submitForm('Publier');
        $this->assertTrue(HuntFactory::repository()->find($hunt->getId())->isAvailable());

        $this->client->request('GET', '/studio/hunts');
        $this->client->submitForm('Dépublier');
        $this->assertFalse(HuntFactory::repository()->find($hunt->getId())->isAvailable());
    }

    public function testHuntWithoutPlayersCanBeDeleted(): void
    {
        $hunt = $this->hunt();

        $this->client->request('GET', '/studio/hunts');
        $this->client->submitForm('Supprimer');

        $this->assertResponseRedirects('/studio/hunts');
        $this->assertNull(HuntFactory::repository()->find($hunt->getId()));
    }

    public function testHuntWithPlayersCannotBeDeleted(): void
    {
        $hunt = $this->hunt();
        ParticipateFactory::createOne(['hunt' => $hunt, 'participant' => UserFactory::createOne()]);

        $this->client->request('GET', '/studio/hunts');
        $this->assertSelectorExists('button.studio-btn-danger[disabled]');
        $this->assertSelectorTextContains('.studio-warning', 'des participants sont inscrits');

        // même en contournant le bouton, le serveur refuse
        $crawler = $this->client->getCrawler();
        $token = $crawler->filter('form[action$="/delete"] input[name="_token"]')->attr('value');
        $this->client->request('POST', '/studio/hunts/'.$hunt->getId().'/delete', ['_token' => $token]);

        $this->assertNotNull(HuntFactory::repository()->find($hunt->getId()));
    }

    public function testHuntOfAnotherTeamIsForbidden(): void
    {
        $other = HuntFactory::createOne(['team' => $this->teamOf('Autre équipe', $this->designer('contributor@example.test'))]);

        $this->client->request('GET', '/studio/hunts/'.$other->getId().'/edit');
        $this->assertResponseStatusCodeSame(403);

        $this->client->request('POST', '/studio/hunts/'.$other->getId().'/delete', ['_token' => 'x']);
        $this->assertResponseStatusCodeSame(403);
        $this->assertNotNull(HuntFactory::repository()->find($other->getId()));
    }

    /**
     * @param array<string, mixed> $attributes
     */
    private function hunt(array $attributes = []): Hunt
    {
        return HuntFactory::createOne(['label' => 'Ma chasse', 'team' => $this->myTeam] + $attributes);
    }
}
