<?php

namespace App\Tests\Studio;

use App\Entity\Hunt;
use App\Enum\RiddleType;
use App\Factory\ChoiceFactory;
use App\Factory\HuntFactory;
use App\Factory\ParticipateFactory;
use App\Factory\RiddleFactory;
use App\Factory\UserFactory;

/**
 * Énigmes d'une chasse : choix de la catégorie, un formulaire par catégorie, modification et suppression.
 */
class RiddlePagesTest extends StudioTestCase
{
    private Hunt $hunt;

    protected function setUp(): void
    {
        parent::setUp();
        $me = $this->designer();
        $this->hunt = HuntFactory::createOne(['label' => 'Chasse du bâtiment M', 'team' => $this->teamOf('Équipe Bâtiment M', $me)]);
        $this->loginAs($me);
    }

    public function testCategoryChoiceOffersTheFourCategories(): void
    {
        $this->client->request('GET', '/studio/hunts/'.$this->hunt->getId().'/riddles/new');

        $this->assertResponseIsSuccessful();
        foreach (['Texte', 'QCM', 'QR Code', 'GPS'] as $category) {
            $this->assertSelectorTextContains('.studio-grid', $category);
        }
    }

    public function testCreateTextRiddle(): void
    {
        $this->submitNew('text', [
            'text_riddle[title]' => 'Le repas de midi',
            'text_riddle[locationText]' => 'Là où les étudiants mangent le midi.',
            'text_riddle[solution]' => 'cafeteria',
            'text_riddle[malus][seconds]' => '30',
        ]);

        $this->assertResponseRedirects('/studio/hunts/'.$this->hunt->getId().'/riddles');
        $riddle = RiddleFactory::repository()->findOneBy(['title' => 'Le repas de midi']);
        $this->assertSame(RiddleType::TEXT, $riddle->getType());
        $this->assertSame('cafeteria', $riddle->getSolution());
        $this->assertSame(1, $riddle->getRiddleOrder());
        $this->assertSame(30, $riddle->getMalus());
    }

    public function testStatementIsRequired(): void
    {
        $this->submitNew('qr_code', [
            'qr_code_riddle[title]' => 'Le code caché',
            'qr_code_riddle[locationText]' => '   ',
            'qr_code_riddle[solution]' => 'RQ-M-2026-03',
        ]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('form', 'L\'énoncé est obligatoire');
        $this->assertSame(0, RiddleFactory::repository()->count([]));
    }

    public function testCreateGpsRiddle(): void
    {
        $this->submitNew('gps', [
            'gps_riddle[title]' => 'Le point de rendez-vous',
            'gps_riddle[locationText]' => 'Approchez-vous du point indiqué.',
            'gps_riddle[latitude]' => '49.243100',
            'gps_riddle[longitude]' => '4.062900',
            'gps_riddle[malus][minutes]' => '1',
            'gps_riddle[malus][seconds]' => '0',
        ]);

        $this->assertResponseRedirects();
        $riddle = RiddleFactory::repository()->findOneBy(['title' => 'Le point de rendez-vous']);
        $this->assertSame('49.243100', $riddle->getLatitude());
        $this->assertSame('4.062900', $riddle->getLongitude());
        $this->assertSame(60, $riddle->getMalus());
    }

    public function testGpsCoordinatesAreRequired(): void
    {
        $this->submitNew('gps', [
            'gps_riddle[title]' => 'Le point de rendez-vous',
            'gps_riddle[locationText]' => 'Approchez-vous du point indiqué.',
        ]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('form', 'La latitude est obligatoire');
    }

    public function testCreateMultipleChoiceRiddleWithExactlyOneCorrectChoice(): void
    {
        $this->submitNew('multiple_choice', $this->qcm([
            ['label' => 'Rouge'],
            ['label' => 'Vert', 'isCorrect' => '1'],
            ['label' => 'Bleu'],
        ]));

        $this->assertResponseRedirects();
        $riddle = RiddleFactory::repository()->findOneBy(['title' => 'La bonne porte']);
        $choices = $riddle->getChoices()->toArray();
        $this->assertCount(3, $choices);
        $this->assertSame(['Vert'], array_values(array_map(
            fn ($choice) => $choice->getLabel(),
            array_filter($choices, fn ($choice) => $choice->isCorrect()),
        )));
    }

    public function testMultipleChoiceNeedsExactlyOneCorrectChoice(): void
    {
        $this->submitNew('multiple_choice', $this->qcm([
            ['label' => 'Rouge', 'isCorrect' => '1'],
            ['label' => 'Vert', 'isCorrect' => '1'],
        ]));
        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('form', 'exactement un choix correct');

        $this->submitNew('multiple_choice', $this->qcm([['label' => 'Seul', 'isCorrect' => '1']]));
        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('form', 'au moins deux choix');

        $this->assertSame(0, RiddleFactory::repository()->count([]));
    }

    public function testEditingAQcmRemovesDeletedChoices(): void
    {
        $riddle = RiddleFactory::createOne(['hunt' => $this->hunt, 'type' => RiddleType::MULTIPLE_CHOICE, 'riddleOrder' => 1, 'title' => 'La bonne porte', 'locationText' => 'Couloir']);
        foreach (['Rouge' => false, 'Vert' => true, 'Bleu' => false] as $label => $correct) {
            ChoiceFactory::createOne(['riddleId' => $riddle, 'label' => $label, 'isCorrect' => $correct]);
        }

        $crawler = $this->client->request('GET', '/studio/riddles/'.$riddle->getId().'/edit');
        $form = $crawler->selectButton('Enregistrer les modifications')->form();
        $values = $form->getPhpValues();
        unset($values['multiple_choice_riddle']['choices'][2]);
        $this->client->request('POST', $form->getUri(), $values);

        $this->assertResponseRedirects();
        $labels = array_map(fn ($choice) => $choice->getLabel(), ChoiceFactory::repository()->findBy(['riddleId' => $riddle]));
        sort($labels);
        $this->assertSame(['Rouge', 'Vert'], $labels);
    }

    public function testDeleteRiddle(): void
    {
        $riddle = RiddleFactory::createOne(['hunt' => $this->hunt, 'riddleOrder' => 1, 'title' => 'À supprimer']);

        $this->client->request('GET', '/studio/hunts/'.$this->hunt->getId().'/riddles');
        $this->client->submitForm('Supprimer');

        $this->assertNull(RiddleFactory::repository()->find($riddle->getId()));
    }

    public function testRiddlesAreLockedOnceAPlayerHasJoined(): void
    {
        $riddle = RiddleFactory::createOne(['hunt' => $this->hunt, 'type' => RiddleType::TEXT, 'riddleOrder' => 1, 'title' => 'Première', 'locationText' => 'Énoncé']);
        ParticipateFactory::createOne(['hunt' => $this->hunt, 'participant' => UserFactory::createOne()]);

        $this->client->request('GET', '/studio/hunts/'.$this->hunt->getId().'/riddles/new/text');
        $this->assertResponseRedirects('/studio/hunts/'.$this->hunt->getId().'/riddles');

        $this->client->request('GET', '/studio/hunts/'.$this->hunt->getId().'/riddles');
        $this->assertSelectorExists('button.studio-btn-danger[disabled]');

        // la correction d'une énigme reste possible, sans changer son ordre
        $this->client->request('GET', '/studio/riddles/'.$riddle->getId().'/edit');
        $this->assertSelectorExists('input[name="text_riddle[riddleOrder]"][disabled]');
    }

    public function testRiddleOfAnotherTeamIsForbidden(): void
    {
        $otherHunt = HuntFactory::createOne(['team' => $this->teamOf('Autre équipe', $this->designer('contributor@example.test'))]);
        $riddle = RiddleFactory::createOne(['hunt' => $otherHunt, 'riddleOrder' => 1]);

        $this->client->request('GET', '/studio/riddles/'.$riddle->getId().'/edit');
        $this->assertResponseStatusCodeSame(403);

        $this->client->request('GET', '/studio/hunts/'.$otherHunt->getId().'/riddles');
        $this->assertResponseStatusCodeSame(403);
    }

    /**
     * @param array<string, string> $values
     */
    private function submitNew(string $category, array $values): void
    {
        $crawler = $this->client->request('GET', '/studio/hunts/'.$this->hunt->getId().'/riddles/new/'.$category);
        $form = $crawler->selectButton('Créer l\'énigme')->form();
        $this->client->request('POST', $form->getUri(), array_replace_recursive($form->getPhpValues(), self::nest($values)));
    }

    /**
     * @param list<array{label: string, isCorrect?: string}> $choices
     *
     * @return array<string, mixed>
     */
    private function qcm(array $choices): array
    {
        return [
            'multiple_choice_riddle[title]' => 'La bonne porte',
            'multiple_choice_riddle[locationText]' => 'Couloir du premier étage.',
            'multiple_choice_riddle[choices]' => $choices,
        ];
    }

    /**
     * transforme des noms de champs « a[b][c] » en tableaux imbriqués, comme le fait PHP.
     *
     * @param array<string, mixed> $values
     *
     * @return array<string, mixed>
     */
    private static function nest(array $values): array
    {
        parse_str(http_build_query($values), $nested);

        return $nested;
    }
}
