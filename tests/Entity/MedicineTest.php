<?php

namespace App\Tests\Entity;

use App\Entity\Medicine;
use App\Entity\Treatment;
use PHPUnit\Framework\TestCase;

class MedicineTest extends TestCase
{
    public function testDefaultCollectionsAreEmpty(): void
    {
        $medicine = new Medicine();
        $this->assertCount(0, $medicine->getTreatments());
    }

    public function testSettersAndGetters(): void
    {
        $medicine = new Medicine();
        $medicine
            ->setName('Doliprane')
            ->setCisCode('12345678')
            ->setDci('Paracétamol')
            ->setPharmaceuticalForm('Comprimé')
            ->setRouteOfAdministration('Orale')
            ->setDosage('1000mg')
            ->setMarketingStatus('Commercialisé');

        $this->assertEquals('Doliprane', $medicine->getName());
        $this->assertEquals('12345678', $medicine->getCisCode());
        $this->assertEquals('Paracétamol', $medicine->getDci());
        $this->assertEquals('Comprimé', $medicine->getPharmaceuticalForm());
        $this->assertEquals('Orale', $medicine->getRouteOfAdministration());
        $this->assertEquals('1000mg', $medicine->getDosage());
        $this->assertEquals('Commercialisé', $medicine->getMarketingStatus());
    }

    public function testAddTreatmentSyncsInverseSide(): void
    {
        $medicine = new Medicine();
        $treatment = new Treatment();

        $medicine->addTreatment($treatment);

        $this->assertCount(1, $medicine->getTreatments());
        $this->assertTrue($medicine->getTreatments()->contains($treatment));
        $this->assertTrue($treatment->getMedicines()->contains($medicine));
    }

    public function testAddTreatmentTwiceDoesNotDuplicate(): void
    {
        $medicine = new Medicine();
        $treatment = new Treatment();

        $medicine->addTreatment($treatment);
        $medicine->addTreatment($treatment);

        $this->assertCount(1, $medicine->getTreatments());
    }

    public function testRemoveTreatmentSyncsInverseSide(): void
    {
        $medicine = new Medicine();
        $treatment = new Treatment();

        $medicine->addTreatment($treatment);
        $medicine->removeTreatment($treatment);

        $this->assertCount(0, $medicine->getTreatments());
        $this->assertFalse($treatment->getMedicines()->contains($medicine));
    }
}
