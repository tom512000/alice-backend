<?php

namespace App\Tests\Entity;

use App\Entity\Consultation;
use App\Entity\Diagnosis;
use App\Entity\Patient;
use App\Entity\Stay;
use App\Entity\User;
use PHPUnit\Framework\TestCase;

class DiagnosisTest extends TestCase
{
    public function testDefaultTypeAndCertainty(): void
    {
        $diagnosis = new Diagnosis();
        $this->assertEquals('principal', $diagnosis->getType());
        $this->assertEquals('confirmed', $diagnosis->getCertainty());
    }

    public function testSettersAndGetters(): void
    {
        $diagnosis = new Diagnosis();
        $date = new \DateTime('2026-02-01');
        $diagnosis
            ->setIcd10Code('E11.9')
            ->setLabel('Diabète de type 2')
            ->setType('secondary')
            ->setCertainty('suspected')
            ->setDiagnosedAt($date)
            ->setNotes('À confirmer par bilan sanguin');

        $this->assertEquals('E11.9', $diagnosis->getIcd10Code());
        $this->assertEquals('Diabète de type 2', $diagnosis->getLabel());
        $this->assertEquals('secondary', $diagnosis->getType());
        $this->assertEquals('suspected', $diagnosis->getCertainty());
        $this->assertSame($date, $diagnosis->getDiagnosedAt());
        $this->assertEquals('À confirmer par bilan sanguin', $diagnosis->getNotes());
    }

    public function testPatientRelation(): void
    {
        $diagnosis = new Diagnosis();
        $patient = new Patient();
        $patient->setLastname('Dupont')->setFirstname('Jean');

        $diagnosis->setPatient($patient);
        $this->assertSame($patient, $diagnosis->getPatient());
    }

    public function testPhysicianRelation(): void
    {
        $diagnosis = new Diagnosis();
        $doctor = new User();
        $doctor->setLogin('dr.test')->setLastname('Test')->setFirstname('Doctor')->setPassword('hashed');

        $diagnosis->setPhysician($doctor);
        $this->assertSame($doctor, $diagnosis->getPhysician());
    }

    public function testConsultationRelationIsNullable(): void
    {
        $diagnosis = new Diagnosis();
        $consultation = new Consultation();

        $diagnosis->setConsultation($consultation);
        $this->assertSame($consultation, $diagnosis->getConsultation());

        $diagnosis->setConsultation(null);
        $this->assertNull($diagnosis->getConsultation());
    }

    public function testStayRelationIsNullable(): void
    {
        $diagnosis = new Diagnosis();
        $stay = new Stay();

        $diagnosis->setStay($stay);
        $this->assertSame($stay, $diagnosis->getStay());

        $diagnosis->setStay(null);
        $this->assertNull($diagnosis->getStay());
    }

    public function testTypesAndCertaintiesConstants(): void
    {
        $this->assertEquals(
            ['principal', 'associated', 'secondary', 'complication', 'differential'],
            Diagnosis::TYPES
        );
        $this->assertEquals(['confirmed', 'suspected', 'excluded'], Diagnosis::CERTAINTIES);
    }
}
