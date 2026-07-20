<?php

namespace App\Tests\Entity;

use App\Entity\Patient;
use App\Entity\TreatPerson;
use PHPUnit\Framework\TestCase;

class TreatPersonTest extends TestCase
{
    public function testSettersAndGetters(): void
    {
        $treatPerson = new TreatPerson();
        $initialDate = new \DateTime('2026-01-01');
        $finalDate = new \DateTime('2026-06-01');

        $treatPerson
            ->setLastName('Martin')
            ->setFirstName('Sophie')
            ->setRelationship('Conjoint')
            ->setPhone('0601020304')
            ->setPersonNumber('P-123')
            ->setInitialDate($initialDate)
            ->setFinalDate($finalDate);

        $this->assertEquals('Martin', $treatPerson->getLastName());
        $this->assertEquals('Sophie', $treatPerson->getFirstName());
        $this->assertEquals('Conjoint', $treatPerson->getRelationship());
        $this->assertEquals('0601020304', $treatPerson->getPhone());
        $this->assertEquals('P-123', $treatPerson->getPersonNumber());
        $this->assertSame($initialDate, $treatPerson->getInitialDate());
        $this->assertSame($finalDate, $treatPerson->getFinalDate());
    }

    public function testFinalDateIsNullable(): void
    {
        $treatPerson = new TreatPerson();
        $treatPerson->setFinalDate(null);

        $this->assertNull($treatPerson->getFinalDate());
    }

    public function testPatientRelation(): void
    {
        $treatPerson = new TreatPerson();
        $patient = new Patient();
        $patient->setLastname('Durand');

        $treatPerson->setPatient($patient);
        $this->assertSame($patient, $treatPerson->getPatient());

        $treatPerson->setPatient(null);
        $this->assertNull($treatPerson->getPatient());
    }
}
