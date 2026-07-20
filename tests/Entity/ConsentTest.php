<?php

namespace App\Tests\Entity;

use App\Entity\Consent;
use App\Entity\Patient;
use PHPUnit\Framework\TestCase;

class ConsentTest extends TestCase
{
    public function testDefaultTypeAndStatus(): void
    {
        $consent = new Consent();
        $this->assertEquals('care', $consent->getType());
        $this->assertEquals('granted', $consent->getStatus());
    }

    public function testSettersAndGetters(): void
    {
        $consent = new Consent();
        $recordedAt = new \DateTime('2024-06-15 14:00:00');

        $consent
            ->setType('data_sharing')
            ->setStatus('withdrawn')
            ->setRecordedAt($recordedAt)
            ->setNotes('Retrait suite à demande écrite du patient.');

        $this->assertEquals('data_sharing', $consent->getType());
        $this->assertEquals('withdrawn', $consent->getStatus());
        $this->assertSame($recordedAt, $consent->getRecordedAt());
        $this->assertEquals('Retrait suite à demande écrite du patient.', $consent->getNotes());
    }

    public function testNotesIsNullable(): void
    {
        $consent = new Consent();
        $consent->setNotes(null);
        $this->assertNull($consent->getNotes());
    }

    public function testPatientRelation(): void
    {
        $consent = new Consent();
        $patient = new Patient();
        $patient->setLastname('Dupont')->setFirstname('Jean');

        $consent->setPatient($patient);
        $this->assertSame($patient, $consent->getPatient());

        $consent->setPatient(null);
        $this->assertNull($consent->getPatient());
    }

    public function testTypesAndStatusesConstants(): void
    {
        $this->assertEquals(['care', 'data_sharing', 'dmp', 'research', 'mssante'], Consent::TYPES);
        $this->assertEquals(['granted', 'refused', 'withdrawn'], Consent::STATUSES);
    }
}
