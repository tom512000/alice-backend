<?php

namespace App\Tests\Entity;

use App\Entity\Patient;
use App\Entity\Stay;
use App\Entity\SurgicalOperation;
use App\Entity\User;
use PHPUnit\Framework\TestCase;

class SurgicalOperationTest extends TestCase
{
    public function testDefaultStatus(): void
    {
        $operation = new SurgicalOperation();
        $this->assertEquals('scheduled', $operation->getStatus());
        $this->assertNull($operation->getCreatedAt());
        $this->assertNull($operation->getUpdatedAt());
    }

    public function testSettersAndGetters(): void
    {
        $operation = new SurgicalOperation();
        $scheduledAt = new \DateTime('2026-08-01 09:00:00');
        $performedAt = new \DateTime('2026-08-01 09:30:00');

        $operation
            ->setOperationType('Appendicectomie')
            ->setStatus('performed')
            ->setScheduledAt($scheduledAt)
            ->setPerformedAt($performedAt)
            ->setDurationMinutes(45)
            ->setOperatingRoom('Bloc 3')
            ->setAnesthesiaType('générale')
            ->setCcamCode('HHFA016')
            ->setPreoperativeNotes('Patient à jeun')
            ->setOperativeReport('Intervention sans incident')
            ->setComplications(null);

        $this->assertEquals('Appendicectomie', $operation->getOperationType());
        $this->assertEquals('performed', $operation->getStatus());
        $this->assertSame($scheduledAt, $operation->getScheduledAt());
        $this->assertSame($performedAt, $operation->getPerformedAt());
        $this->assertEquals(45, $operation->getDurationMinutes());
        $this->assertEquals('Bloc 3', $operation->getOperatingRoom());
        $this->assertEquals('générale', $operation->getAnesthesiaType());
        $this->assertEquals('HHFA016', $operation->getCcamCode());
        $this->assertEquals('Patient à jeun', $operation->getPreoperativeNotes());
        $this->assertEquals('Intervention sans incident', $operation->getOperativeReport());
        $this->assertNull($operation->getComplications());
    }

    public function testPatientRelation(): void
    {
        $operation = new SurgicalOperation();
        $patient = new Patient();
        $patient->setLastname('Durand');

        $operation->setPatient($patient);
        $this->assertSame($patient, $operation->getPatient());
    }

    public function testStayRelationIsNullable(): void
    {
        $operation = new SurgicalOperation();
        $stay = new Stay();

        $operation->setStay($stay);
        $this->assertSame($stay, $operation->getStay());

        $operation->setStay(null);
        $this->assertNull($operation->getStay());
    }

    public function testSurgeonAndAnesthesiologistRelations(): void
    {
        $operation = new SurgicalOperation();
        $surgeon = new User();
        $surgeon->setLogin('dr.surgeon')->setLastname('Surgeon')->setFirstname('Dr')->setPassword('hashed');
        $anesthesiologist = new User();
        $anesthesiologist->setLogin('dr.anesthesia')->setLastname('Anesthesia')->setFirstname('Dr')->setPassword('hashed');

        $operation->setLeadSurgeon($surgeon);
        $operation->setAnesthesiologist($anesthesiologist);

        $this->assertSame($surgeon, $operation->getLeadSurgeon());
        $this->assertSame($anesthesiologist, $operation->getAnesthesiologist());

        $operation->setAnesthesiologist(null);
        $this->assertNull($operation->getAnesthesiologist());
    }

    public function testInitTimestampsSetsCreatedAndUpdatedAt(): void
    {
        $operation = new SurgicalOperation();
        $operation->initTimestamps();

        $this->assertInstanceOf(\DateTimeInterface::class, $operation->getCreatedAt());
        $this->assertInstanceOf(\DateTimeInterface::class, $operation->getUpdatedAt());
    }

    public function testUpdateTimestampUpdatesOnlyUpdatedAt(): void
    {
        $operation = new SurgicalOperation();
        $operation->initTimestamps();
        $createdAt = $operation->getCreatedAt();

        $operation->updateTimestamp();

        $this->assertSame($createdAt, $operation->getCreatedAt());
        $this->assertInstanceOf(\DateTimeInterface::class, $operation->getUpdatedAt());
    }
}
