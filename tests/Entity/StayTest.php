<?php

namespace App\Tests\Entity;

use App\Entity\Bed;
use App\Entity\Observation;
use App\Entity\Patient;
use App\Entity\Service;
use App\Entity\Stay;
use PHPUnit\Framework\TestCase;

class StayTest extends TestCase
{
    public function testDefaultCollectionsAreEmpty(): void
    {
        $stay = new Stay();
        $this->assertCount(0, $stay->getObservations());
    }

    public function testSettersAndGetters(): void
    {
        $stay = new Stay();
        $startDate = new \DateTime('2024-01-10');
        $endDate = new \DateTime('2024-01-20');

        $stay
            ->setStartDate($startDate)
            ->setEndDate($endDate)
            ->setRoom('101')
            ->setObservation('RAS');

        $this->assertSame($startDate, $stay->getStartDate());
        $this->assertSame($endDate, $stay->getEndDate());
        $this->assertEquals('101', $stay->getRoom());
        $this->assertEquals('RAS', $stay->getObservation());

        $stay->setEndDate(null);
        $this->assertNull($stay->getEndDate());
    }

    public function testPatientRelation(): void
    {
        $stay = new Stay();
        $patient = new Patient();
        $patient->setLastname('Dupont')->setFirstname('Jean');

        $stay->setPatient($patient);
        $this->assertSame($patient, $stay->getPatient());
    }

    public function testServiceRelation(): void
    {
        $stay = new Stay();
        $service = new Service();
        $service->setServiceName('Cardiologie');

        $stay->setService($service);
        $this->assertSame($service, $stay->getService());

        $stay->setService(null);
        $this->assertNull($stay->getService());
    }

    public function testBedRelation(): void
    {
        $stay = new Stay();
        $bed = new Bed();
        $bed->setLabel('Lit A');

        $stay->setBed($bed);
        $this->assertSame($bed, $stay->getBed());

        $stay->setBed(null);
        $this->assertNull($stay->getBed());
    }

    public function testAddAndRemoveObservationSynchronizesInverseSide(): void
    {
        $stay = new Stay();
        $observation = new Observation();
        $observation->setObservationDate(new \DateTime())->setNote('Constantes normales');

        $stay->addObservation($observation);
        $this->assertCount(1, $stay->getObservations());
        $this->assertTrue($stay->getObservations()->contains($observation));
        $this->assertSame($stay, $observation->getStay());

        $stay->addObservation($observation);
        $this->assertCount(1, $stay->getObservations(), 'Adding the same observation twice should not duplicate it');

        $stay->removeObservation($observation);
        $this->assertCount(0, $stay->getObservations());
        $this->assertNull($observation->getStay());
    }

    public function testInitTimestampsSetsCreatedAndUpdatedAt(): void
    {
        $stay = new Stay();
        $this->assertNull($stay->getCreatedAt());
        $this->assertNull($stay->getUpdatedAt());

        $stay->initTimestamps();

        $this->assertInstanceOf(\DateTimeInterface::class, $stay->getCreatedAt());
        $this->assertInstanceOf(\DateTimeInterface::class, $stay->getUpdatedAt());
    }

    public function testUpdateTimestampChangesOnlyUpdatedAt(): void
    {
        $stay = new Stay();
        $stay->initTimestamps();
        $createdAt = $stay->getCreatedAt();

        usleep(1000);
        $stay->updateTimestamp();

        $this->assertSame($createdAt, $stay->getCreatedAt());
        $this->assertGreaterThanOrEqual($createdAt, $stay->getUpdatedAt());
    }
}
