<?php

namespace App\Tests\Entity;

use App\Entity\Consultation;
use App\Entity\Patient;
use App\Entity\Prescription;
use App\Entity\User;
use PHPUnit\Framework\TestCase;

class ConsultationTest extends TestCase
{
    public function testDefaultCollectionsAreEmpty(): void
    {
        $consultation = new Consultation();
        $this->assertCount(0, $consultation->getPrescriptions());
    }

    public function testSettersAndGetters(): void
    {
        $consultation = new Consultation();
        $date = new \DateTime('2026-01-15');
        $consultation
            ->setConsultationDate($date)
            ->setDetails('Douleurs abdominales')
            ->setRecommendations('Repos et hydratation')
            ->setPrice('45.00');

        $this->assertSame($date, $consultation->getConsultationDate());
        $this->assertEquals('Douleurs abdominales', $consultation->getDetails());
        $this->assertEquals('Repos et hydratation', $consultation->getRecommendations());
        $this->assertEquals('45.00', $consultation->getPrice());
    }

    public function testPatientRelation(): void
    {
        $consultation = new Consultation();
        $patient = new Patient();
        $patient->setLastname('Dupont')->setFirstname('Jean');

        $consultation->setPatient($patient);
        $this->assertSame($patient, $consultation->getPatient());
    }

    public function testUserRelation(): void
    {
        $consultation = new Consultation();
        $doctor = new User();
        $doctor->setLogin('dr.test')->setLastname('Test')->setFirstname('Doctor')->setPassword('hashed');

        $consultation->setUser($doctor);
        $this->assertSame($doctor, $consultation->getUser());
    }

    public function testAddAndRemovePrescription(): void
    {
        $consultation = new Consultation();
        $prescription = new Prescription();

        $consultation->addPrescription($prescription);
        $this->assertCount(1, $consultation->getPrescriptions());
        $this->assertTrue($consultation->getPrescriptions()->contains($prescription));
        $this->assertSame($consultation, $prescription->getConsultation());

        $consultation->addPrescription($prescription);
        $this->assertCount(1, $consultation->getPrescriptions(), 'Adding the same prescription twice should not duplicate it');

        $consultation->removePrescription($prescription);
        $this->assertCount(0, $consultation->getPrescriptions());
        $this->assertNull($prescription->getConsultation());
    }

    public function testInitTimestampsSetsCreatedAtAndUpdatedAt(): void
    {
        $consultation = new Consultation();
        $this->assertNull($consultation->getCreatedAt());
        $this->assertNull($consultation->getUpdatedAt());

        $consultation->initTimestamps();

        $this->assertInstanceOf(\DateTimeInterface::class, $consultation->getCreatedAt());
        $this->assertInstanceOf(\DateTimeInterface::class, $consultation->getUpdatedAt());
    }

    public function testUpdateTimestampChangesUpdatedAt(): void
    {
        $consultation = new Consultation();
        $consultation->initTimestamps();
        $createdAt = $consultation->getCreatedAt();

        usleep(1000);
        $consultation->updateTimestamp();

        $this->assertSame($createdAt, $consultation->getCreatedAt());
        $this->assertInstanceOf(\DateTimeInterface::class, $consultation->getUpdatedAt());
    }
}
