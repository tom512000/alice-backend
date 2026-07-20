<?php

namespace App\Tests\Entity;

use App\Entity\Medicine;
use App\Entity\Pathology;
use App\Entity\Prescription;
use App\Entity\Take;
use App\Entity\Treatment;
use PHPUnit\Framework\TestCase;

class TreatmentTest extends TestCase
{
    public function testDefaultCollectionsAreEmpty(): void
    {
        $treatment = new Treatment();
        $this->assertCount(0, $treatment->getMedicines());
        $this->assertCount(0, $treatment->getPathologies());
        $this->assertCount(0, $treatment->getPrescriptions());
        $this->assertCount(0, $treatment->getTakes());
    }

    public function testSettersAndGetters(): void
    {
        $treatment = new Treatment();
        $treatment
            ->setName('Amoxicilline 500mg')
            ->setNumberOfIntakes(3)
            ->setPosology('1 comprimé matin, midi et soir');

        $this->assertEquals('Amoxicilline 500mg', $treatment->getName());
        $this->assertEquals(3, $treatment->getNumberOfIntakes());
        $this->assertEquals('1 comprimé matin, midi et soir', $treatment->getPosology());
    }

    public function testAddAndRemoveMedicine(): void
    {
        $treatment = new Treatment();
        $medicine = new Medicine();
        $medicine->setName('Doliprane');

        $treatment->addMedicine($medicine);
        $this->assertCount(1, $treatment->getMedicines());
        $this->assertTrue($treatment->getMedicines()->contains($medicine));

        $treatment->addMedicine($medicine);
        $this->assertCount(1, $treatment->getMedicines(), 'Adding the same medicine twice should not duplicate it');

        $treatment->removeMedicine($medicine);
        $this->assertCount(0, $treatment->getMedicines());
    }

    public function testAddAndRemovePathology(): void
    {
        $treatment = new Treatment();
        $pathology = new Pathology();
        $pathology->setName('Hypertension');

        $treatment->addPathology($pathology);
        $this->assertCount(1, $treatment->getPathologies());
        $this->assertTrue($treatment->getPathologies()->contains($pathology));

        $treatment->addPathology($pathology);
        $this->assertCount(1, $treatment->getPathologies(), 'Adding the same pathology twice should not duplicate it');

        $treatment->removePathology($pathology);
        $this->assertCount(0, $treatment->getPathologies());
    }

    public function testAddPrescriptionMaintainsBidirectionalRelation(): void
    {
        $treatment = new Treatment();
        $prescription = new Prescription();

        $treatment->addPrescription($prescription);

        $this->assertCount(1, $treatment->getPrescriptions());
        $this->assertTrue($treatment->getPrescriptions()->contains($prescription));
        $this->assertTrue($prescription->getTreatments()->contains($treatment));

        $treatment->addPrescription($prescription);
        $this->assertCount(1, $treatment->getPrescriptions(), 'Adding the same prescription twice should not duplicate it');
    }

    public function testRemovePrescriptionMaintainsBidirectionalRelation(): void
    {
        $treatment = new Treatment();
        $prescription = new Prescription();

        $treatment->addPrescription($prescription);
        $treatment->removePrescription($prescription);

        $this->assertCount(0, $treatment->getPrescriptions());
        $this->assertFalse($prescription->getTreatments()->contains($treatment));
    }

    public function testAddTakeMaintainsBidirectionalRelation(): void
    {
        $treatment = new Treatment();
        $take = new Take();

        $treatment->addTake($take);

        $this->assertCount(1, $treatment->getTakes());
        $this->assertTrue($treatment->getTakes()->contains($take));
        $this->assertSame($treatment, $take->getTreatment());

        $treatment->addTake($take);
        $this->assertCount(1, $treatment->getTakes(), 'Adding the same take twice should not duplicate it');
    }

    public function testRemoveTakeClearsInverseSideOnlyIfStillLinked(): void
    {
        $treatment = new Treatment();
        $take = new Take();

        $treatment->addTake($take);
        $treatment->removeTake($take);

        $this->assertCount(0, $treatment->getTakes());
        $this->assertNull($take->getTreatment());
    }

    public function testRemoveTakeDoesNotClearInverseSideIfReassignedElsewhere(): void
    {
        $treatment = new Treatment();
        $otherTreatment = new Treatment();
        $take = new Take();

        $treatment->addTake($take);
        $take->setTreatment($otherTreatment);
        $treatment->removeTake($take);

        $this->assertSame($otherTreatment, $take->getTreatment());
    }
}
