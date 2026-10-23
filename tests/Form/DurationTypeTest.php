<?php

namespace App\Tests\Form;

use App\Form\DurationType;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\Test\TypeTestCase;
use Symfony\Component\Validator\Validation;

// le cas de test de Symfony crée un faux répartiteur d'événements sans attente
#[AllowMockObjectsWithoutExpectations]
class DurationTypeTest extends TypeTestCase
{
    protected function getExtensions(): array
    {
        return [new ValidatorExtension(Validation::createValidator())];
    }

    public function testHoursMinutesSecondsAreStoredInSeconds(): void
    {
        $form = $this->factory->create(DurationType::class);
        $form->submit(['hours' => '1', 'minutes' => '30', 'seconds' => '15']);

        $this->assertTrue($form->isSynchronized());
        $this->assertSame(5415, $form->getData());
    }

    public function testEmptyPartsCountAsZero(): void
    {
        $form = $this->factory->create(DurationType::class);
        $form->submit(['hours' => '', 'minutes' => '45', 'seconds' => '']);

        $this->assertSame(2700, $form->getData());
    }

    public function testSecondsAreSplitForDisplay(): void
    {
        $form = $this->factory->create(DurationType::class, 5400);

        $this->assertSame(1, $form->get('hours')->getData());
        $this->assertSame(30, $form->get('minutes')->getData());
        $this->assertSame(0, $form->get('seconds')->getData());
    }
}
