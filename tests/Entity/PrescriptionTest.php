<?php

namespace App\Tests\Entity;

use App\Entity\Consultation;
use App\Entity\Prescription;
use App\Entity\Treatment;
use App\Entity\User;
use PHPUnit\Framework\TestCase;

class PrescriptionTest extends TestCase
{
    public function testDefaults(): void
    {
        $prescription = new Prescription();
        $this->assertCount(0, $prescription->getTreatments());
        $this->assertFalse($prescription->isOverrideAllergyWarning());
    }

    public function testSettersAndGetters(): void
    {
        $prescription = new Prescription();
        $prescription
            ->setNumber('ORD-2024-001')
            ->setOverrideAllergyWarning(true);

        $this->assertEquals('ORD-2024-001', $prescription->getNumber());
        $this->assertTrue($prescription->isOverrideAllergyWarning());

        $prescription->setOverrideAllergyWarning(false);
        $this->assertFalse($prescription->isOverrideAllergyWarning());
    }

    public function testAddAndRemoveTreatment(): void
    {
        $prescription = new Prescription();
        $treatment = new Treatment();
        $treatment->setName('Paracétamol 500mg');

        $prescription->addTreatment($treatment);
        $this->assertCount(1, $prescription->getTreatments());
        $this->assertTrue($prescription->getTreatments()->contains($treatment));

        $prescription->addTreatment($treatment);
        $this->assertCount(1, $prescription->getTreatments(), 'Adding the same treatment twice should not duplicate it');

        $prescription->removeTreatment($treatment);
        $this->assertCount(0, $prescription->getTreatments());
    }

    public function testConsultationRelation(): void
    {
        $prescription = new Prescription();
        $consultation = new Consultation();

        $prescription->setConsultation($consultation);
        $this->assertSame($consultation, $prescription->getConsultation());

        $prescription->setConsultation(null);
        $this->assertNull($prescription->getConsultation());
    }

    public function testUserRelation(): void
    {
        $prescription = new Prescription();
        $doctor = new User();
        $doctor->setLogin('dr.test')->setLastname('Test')->setFirstname('Doctor')->setPassword('hashed');

        $prescription->setUser($doctor);
        $this->assertSame($doctor, $prescription->getUser());

        $prescription->setUser(null);
        $this->assertNull($prescription->getUser());
    }
}
