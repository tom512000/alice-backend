<?php

namespace App\Tests\Entity;

use App\Entity\Pathology;
use App\Entity\Treatment;
use PHPUnit\Framework\TestCase;

class PathologyTest extends TestCase
{
    public function testDefaultCollectionsAreEmpty(): void
    {
        $pathology = new Pathology();
        $this->assertCount(0, $pathology->getTreatments());
    }

    public function testSettersAndGetters(): void
    {
        $pathology = new Pathology();
        $pathology
            ->setName('Diabète de type 2')
            ->setChronicPerDay(2)
            ->setDurationBetweenTakes(12);

        $this->assertEquals('Diabète de type 2', $pathology->getName());
        $this->assertEquals(2, $pathology->getChronicPerDay());
        $this->assertEquals(12, $pathology->getDurationBetweenTakes());
    }

    public function testAddTreatmentSyncsInverseSide(): void
    {
        $pathology = new Pathology();
        $treatment = new Treatment();

        $pathology->addTreatment($treatment);

        $this->assertCount(1, $pathology->getTreatments());
        $this->assertTrue($pathology->getTreatments()->contains($treatment));
        $this->assertTrue($treatment->getPathologies()->contains($pathology));
    }

    public function testAddTreatmentTwiceDoesNotDuplicate(): void
    {
        $pathology = new Pathology();
        $treatment = new Treatment();

        $pathology->addTreatment($treatment);
        $pathology->addTreatment($treatment);

        $this->assertCount(1, $pathology->getTreatments());
    }

    public function testRemoveTreatmentSyncsInverseSide(): void
    {
        $pathology = new Pathology();
        $treatment = new Treatment();

        $pathology->addTreatment($treatment);
        $pathology->removeTreatment($treatment);

        $this->assertCount(0, $pathology->getTreatments());
        $this->assertFalse($treatment->getPathologies()->contains($pathology));
    }
}
