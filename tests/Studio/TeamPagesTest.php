<?php

namespace App\Tests\Studio;

use App\Factory\TeamFactory;
use App\Factory\UserFactory;

/**
 * Accès au Studio, équipe active et pages des équipes de conception.
 */
class TeamPagesTest extends StudioTestCase
{
    public function testAnonymousVisitorIsSentToLogin(): void
    {
        $this->client->request('GET', '/studio/teams');

        $this->assertResponseRedirects('/login');
    }

    public function testPlayerCannotEnterTheStudio(): void
    {
        $this->loginAs(UserFactory::createOne(['roles' => ['ROLE_USER']]));
        $this->client->request('GET', '/studio/teams');

        $this->assertResponseStatusCodeSame(403);
    }

    public function testDesignerWithoutTeamIsInvitedToCreateOne(): void
    {
        $this->loginAs($this->designer());
        $this->client->request('GET', '/studio');

        $this->assertResponseRedirects('/studio/teams');
        $this->client->followRedirect();
        $this->assertSelectorTextContains('.studio-flash', 'créer ton équipe');
    }

    public function testTeamsPageListsOnlyMyTeamsAndTheirMembers(): void
    {
        $me = $this->designer();
        $colleague = $this->designer('contributor@example.test');
        $this->teamOf('Équipe Bâtiment M', $me, $colleague);
        $this->teamOf('Équipe des autres', $this->designer('contributor@example.test'));

        $this->loginAs($me);
        $this->client->request('GET', '/studio/teams');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('.studio-team-list', 'Équipe Bâtiment M');
        $this->assertSelectorTextContains('.studio-team-list', 'contributor@example.test');
        $this->assertSelectorTextNotContains('.studio-team-list', 'Équipe des autres');
    }

    public function testCreatingATeamMakesMeFounderMemberAndActive(): void
    {
        $me = $this->designer();
        $this->loginAs($me);

        $this->client->request('GET', '/studio/teams/new');
        $this->client->submitForm('Créer l\'équipe', [
            'team[label]' => 'Équipe Bâtiment M',
            'team[plainPassword][first]' => 'TeamQuest2026!',
            'team[plainPassword][second]' => 'TeamQuest2026!',
        ]);

        $this->assertResponseRedirects('/studio/teams');
        $team = TeamFactory::repository()->findOneBy(['label' => 'Équipe Bâtiment M']);
        $this->assertNotNull($team);
        $this->assertSame($me->getId(), $team->getFounder()?->getId());
        $this->assertSame([$me->getId()], array_map(fn ($member) => $member->getId(), $team->getMembers()));
        $this->assertTrue(password_verify('TeamQuest2026!', (string) $team->getPassword()));

        $this->client->followRedirect();
        $this->assertSelectorTextContains('.studio-active-team', 'Équipe Bâtiment M');
    }

    public function testDuplicateNameAndWeakPasswordAreRefused(): void
    {
        $this->teamOf('Équipe Bâtiment M', $this->designer('contributor@example.test'));
        $this->loginAs($this->designer());

        $this->client->request('GET', '/studio/teams/new');
        $this->client->submitForm('Créer l\'équipe', [
            'team[label]' => 'Équipe Bâtiment M',
            'team[plainPassword][first]' => 'faible',
            'team[plainPassword][second]' => 'faible',
        ]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('form', 'déjà utilisé');
        $this->assertSelectorTextContains('form', 'au moins 12 caractères');
        $this->assertSame(1, TeamFactory::repository()->count(['label' => 'Équipe Bâtiment M']));
    }

    public function testSwitchingTheActiveTeam(): void
    {
        $me = $this->designer();
        $this->teamOf('A Équipe', $me);
        $second = $this->teamOf('B Équipe', $me);
        $this->loginAs($me);

        $this->client->request('GET', '/studio/teams');
        // par défaut : la première équipe par ordre alphabétique
        $this->assertSelectorTextContains('.studio-active-team', 'A Équipe');

        $this->client->submitForm('Définir comme équipe active');
        $this->client->request('GET', '/studio/teams');

        $this->assertSelectorTextContains('.studio-active-team', $second->getLabel());
    }

    public function testCannotActivateATeamIAmNotIn(): void
    {
        $other = $this->teamOf('Équipe des autres', $this->designer('contributor@example.test'));
        $this->loginAs($this->designer());

        $this->client->request('POST', '/studio/teams/'.$other->getId().'/activate', ['_token' => 'x']);

        $this->assertResponseStatusCodeSame(403);
    }
}
