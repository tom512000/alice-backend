<?php

namespace App\Tests\Entity;

use App\Entity\Allergy;
use App\Entity\Patient;
use PHPUnit\Framework\TestCase;

class AllergyTest extends TestCase
{
    public function testDefaultCollectionIsEmpty(): void
    {
        $allergy = new Allergy();
        $this->assertCount(0, $allergy->getPatients());
    }

    public function testSettersAndGetters(): void
    {
        $allergy = new Allergy();
        $allergy->setName('Pénicilline');

        $this->assertEquals('Pénicilline', $allergy->getName());
    }

    public function testAddAndRemovePatientIsBidirectional(): void
    {
        $allergy = new Allergy();
        $patient = new Patient();

        $allergy->addPatient($patient);
        $this->assertCount(1, $allergy->getPatients());
        $this->assertTrue($allergy->getPatients()->contains($patient));
        $this->assertCount(1, $patient->getAllergies());
        $this->assertTrue($patient->getAllergies()->contains($allergy));

        $allergy->addPatient($patient);
        $this->assertCount(1, $allergy->getPatients(), 'Adding the same patient twice should not duplicate it');

        $allergy->removePatient($patient);
        $this->assertCount(0, $allergy->getPatients());
        $this->assertCount(0, $patient->getAllergies());
    }
}
