<?php

namespace App\Tests\Entity;

use App\Entity\Patient;
use App\Entity\Stay;
use App\Entity\User;
use App\Entity\VitalSign;
use PHPUnit\Framework\TestCase;

class VitalSignTest extends TestCase
{
    public function testSettersAndGetters(): void
    {
        $vitalSign = new VitalSign();
        $recordedAt = new \DateTime('2026-08-01 10:00:00');

        $vitalSign
            ->setRecordedAt($recordedAt)
            ->setTemperature('37.2')
            ->setSystolicBp(120)
            ->setDiastolicBp(80)
            ->setHeartRate(72)
            ->setOxygenSaturation('98.0')
            ->setRespiratoryRate(16)
            ->setWeight('70.5')
            ->setHeight('175.0')
            ->setBloodGlucose('1.05')
            ->setPainScore(2)
            ->setNotes('Patient stable');

        $this->assertSame($recordedAt, $vitalSign->getRecordedAt());
        $this->assertEquals('37.2', $vitalSign->getTemperature());
        $this->assertEquals(120, $vitalSign->getSystolicBp());
        $this->assertEquals(80, $vitalSign->getDiastolicBp());
        $this->assertEquals(72, $vitalSign->getHeartRate());
        $this->assertEquals('98.0', $vitalSign->getOxygenSaturation());
        $this->assertEquals(16, $vitalSign->getRespiratoryRate());
        $this->assertEquals('70.5', $vitalSign->getWeight());
        $this->assertEquals('175.0', $vitalSign->getHeight());
        $this->assertEquals('1.05', $vitalSign->getBloodGlucose());
        $this->assertEquals(2, $vitalSign->getPainScore());
        $this->assertEquals('Patient stable', $vitalSign->getNotes());
    }

    public function testOptionalFieldsCanBeNull(): void
    {
        $vitalSign = new VitalSign();

        $vitalSign
            ->setTemperature(null)
            ->setSystolicBp(null)
            ->setDiastolicBp(null)
            ->setHeartRate(null)
            ->setOxygenSaturation(null)
            ->setRespiratoryRate(null)
            ->setWeight(null)
            ->setHeight(null)
            ->setBloodGlucose(null)
            ->setPainScore(null)
            ->setNotes(null);

        $this->assertNull($vitalSign->getTemperature());
        $this->assertNull($vitalSign->getSystolicBp());
        $this->assertNull($vitalSign->getDiastolicBp());
        $this->assertNull($vitalSign->getHeartRate());
        $this->assertNull($vitalSign->getOxygenSaturation());
        $this->assertNull($vitalSign->getRespiratoryRate());
        $this->assertNull($vitalSign->getWeight());
        $this->assertNull($vitalSign->getHeight());
        $this->assertNull($vitalSign->getBloodGlucose());
        $this->assertNull($vitalSign->getPainScore());
        $this->assertNull($vitalSign->getNotes());
    }

    public function testPatientRelation(): void
    {
        $vitalSign = new VitalSign();
        $patient = new Patient();
        $patient->setLastname('Durand');

        $vitalSign->setPatient($patient);
        $this->assertSame($patient, $vitalSign->getPatient());
    }

    public function testStayRelationIsNullable(): void
    {
        $vitalSign = new VitalSign();
        $stay = new Stay();

        $vitalSign->setStay($stay);
        $this->assertSame($stay, $vitalSign->getStay());

        $vitalSign->setStay(null);
        $this->assertNull($vitalSign->getStay());
    }

    public function testRecordedByRelation(): void
    {
        $vitalSign = new VitalSign();
        $nurse = new User();
        $nurse->setLogin('inf.test')->setLastname('Test')->setFirstname('Nurse')->setPassword('hashed');

        $vitalSign->setRecordedBy($nurse);
        $this->assertSame($nurse, $vitalSign->getRecordedBy());

        $vitalSign->setRecordedBy(null);
        $this->assertNull($vitalSign->getRecordedBy());
    }
}
