<?php

namespace App\Tests\Entity;

use App\Entity\Allergy;
use App\Entity\Patient;
use App\Entity\User;
use PHPUnit\Framework\TestCase;

class PatientTest extends TestCase
{
    public function testDefaultCollectionsAreEmpty(): void
    {
        $patient = new Patient();
        $this->assertCount(0, $patient->getAllergies());
        $this->assertCount(0, $patient->getConsultations());
        $this->assertCount(0, $patient->getStays());
        $this->assertCount(0, $patient->getAppointments());
        $this->assertCount(0, $patient->getMedicalExams());
    }

    public function testSettersAndGetters(): void
    {
        $patient = new Patient();
        $patient
            ->setLastname('Dupont')
            ->setFirstname('Jean')
            ->setGender('M')
            ->setNss('1234567890123')
            ->setBloodType('A+')
            ->setEmail('jean@test.com')
            ->setCity('Paris')
            ->setPostalCode('75001')
            ->setEmergencyContactName('Dupont Marie')
            ->setEmergencyContactPhone('0600000000');

        $this->assertEquals('Dupont', $patient->getLastname());
        $this->assertEquals('Jean', $patient->getFirstname());
        $this->assertEquals('M', $patient->getGender());
        $this->assertEquals('1234567890123', $patient->getNss());
        $this->assertEquals('A+', $patient->getBloodType());
        $this->assertEquals('jean@test.com', $patient->getEmail());
        $this->assertEquals('Paris', $patient->getCity());
        $this->assertEquals('75001', $patient->getPostalCode());
        $this->assertEquals('Dupont Marie', $patient->getEmergencyContactName());
        $this->assertEquals('0600000000', $patient->getEmergencyContactPhone());
    }

    public function testAddAndRemoveAllergy(): void
    {
        $patient = new Patient();
        $allergy = new Allergy();
        $allergy->setName('Pénicilline');

        $patient->addAllergy($allergy);
        $this->assertCount(1, $patient->getAllergies());
        $this->assertTrue($patient->getAllergies()->contains($allergy));

        $patient->addAllergy($allergy);
        $this->assertCount(1, $patient->getAllergies(), 'Adding the same allergy twice should not duplicate it');

        $patient->removeAllergy($allergy);
        $this->assertCount(0, $patient->getAllergies());
    }

    public function testTreatingDoctorRelation(): void
    {
        $patient = new Patient();
        $doctor = new User();
        $doctor->setLogin('dr.test')->setLastname('Test')->setFirstname('Doctor')->setPassword('hashed');

        $patient->setTreatingDoctor($doctor);
        $this->assertSame($doctor, $patient->getTreatingDoctor());

        $patient->setTreatingDoctor(null);
        $this->assertNull($patient->getTreatingDoctor());
    }
}
