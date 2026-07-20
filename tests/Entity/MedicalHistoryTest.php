<?php

namespace App\Tests\Entity;

use App\Entity\MedicalHistory;
use App\Entity\Patient;
use App\Entity\User;
use PHPUnit\Framework\TestCase;

class MedicalHistoryTest extends TestCase
{
    public function testIsActiveDefaultsToTrue(): void
    {
        $history = new MedicalHistory();
        $this->assertTrue($history->isActive());
    }

    public function testSettersAndGetters(): void
    {
        $history = new MedicalHistory();
        $history
            ->setType('surgical')
            ->setDescription('Appendicectomie')
            ->setDiagnosisYear(2010)
            ->setIsActive(false);

        $this->assertEquals('surgical', $history->getType());
        $this->assertEquals('Appendicectomie', $history->getDescription());
        $this->assertEquals(2010, $history->getDiagnosisYear());
        $this->assertFalse($history->isActive());
    }

    public function testPatientAndRecordedByRelations(): void
    {
        $history = new MedicalHistory();
        $patient = new Patient();
        $doctor = new User();
        $doctor->setLogin('dr.test')->setLastname('Test')->setFirstname('Doctor')->setPassword('hashed');

        $history->setPatient($patient);
        $history->setRecordedBy($doctor);

        $this->assertSame($patient, $history->getPatient());
        $this->assertSame($doctor, $history->getRecordedBy());

        $history->setRecordedBy(null);
        $this->assertNull($history->getRecordedBy());
    }

    public function testInitTimestampSetsCreatedAt(): void
    {
        $history = new MedicalHistory();
        $this->assertNull($history->getCreatedAt());

        $history->initTimestamp();

        $this->assertInstanceOf(\DateTimeInterface::class, $history->getCreatedAt());
    }
}
