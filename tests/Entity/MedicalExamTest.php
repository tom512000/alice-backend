<?php

namespace App\Tests\Entity;

use App\Entity\Consultation;
use App\Entity\MedicalExam;
use App\Entity\Patient;
use App\Entity\Stay;
use App\Entity\User;
use PHPUnit\Framework\TestCase;

class MedicalExamTest extends TestCase
{
    public function testSettersAndGetters(): void
    {
        $exam = new MedicalExam();
        $requestDate = new \DateTime('2024-01-10');
        $resultDate = new \DateTime('2024-01-15');

        $exam
            ->setType('blood_test')
            ->setRequestDate($requestDate)
            ->setResultDate($resultDate)
            ->setDescription('Bilan sanguin complet')
            ->setResults('RAS');

        $this->assertEquals('blood_test', $exam->getType());
        $this->assertSame($requestDate, $exam->getRequestDate());
        $this->assertSame($resultDate, $exam->getResultDate());
        $this->assertEquals('Bilan sanguin complet', $exam->getDescription());
        $this->assertEquals('RAS', $exam->getResults());
    }

    public function testPatientAndPrescribedByRelations(): void
    {
        $exam = new MedicalExam();
        $patient = new Patient();
        $doctor = new User();
        $doctor->setLogin('dr.test')->setLastname('Test')->setFirstname('Doctor')->setPassword('hashed');

        $exam->setPatient($patient);
        $exam->setPrescribedBy($doctor);

        $this->assertSame($patient, $exam->getPatient());
        $this->assertSame($doctor, $exam->getPrescribedBy());
    }

    public function testConsultationAndStayRelationsAreNullable(): void
    {
        $exam = new MedicalExam();
        $consultation = new Consultation();
        $stay = new Stay();

        $exam->setConsultation($consultation);
        $exam->setStay($stay);
        $this->assertSame($consultation, $exam->getConsultation());
        $this->assertSame($stay, $exam->getStay());

        $exam->setConsultation(null);
        $exam->setStay(null);
        $this->assertNull($exam->getConsultation());
        $this->assertNull($exam->getStay());
    }

    public function testInitTimestampsSetsCreatedAndUpdatedAt(): void
    {
        $exam = new MedicalExam();
        $this->assertNull($exam->getCreatedAt());
        $this->assertNull($exam->getUpdatedAt());

        $exam->initTimestamps();

        $this->assertInstanceOf(\DateTimeInterface::class, $exam->getCreatedAt());
        $this->assertInstanceOf(\DateTimeInterface::class, $exam->getUpdatedAt());
    }

    public function testUpdateTimestampOnlyChangesUpdatedAt(): void
    {
        $exam = new MedicalExam();
        $exam->initTimestamps();
        $createdAt = $exam->getCreatedAt();

        usleep(1000);
        $exam->updateTimestamp();

        $this->assertSame($createdAt, $exam->getCreatedAt());
        $this->assertInstanceOf(\DateTimeInterface::class, $exam->getUpdatedAt());
    }
}
