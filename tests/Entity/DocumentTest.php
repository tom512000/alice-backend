<?php

namespace App\Tests\Entity;

use App\Entity\Document;
use App\Entity\Patient;
use App\Entity\User;
use PHPUnit\Framework\TestCase;

class DocumentTest extends TestCase
{
    public function testSettersAndGetters(): void
    {
        $document = new Document();
        $document
            ->setType('lab_result')
            ->setTitle('Bilan sanguin')
            ->setOriginalName('bilan.pdf')
            ->setMimeType('application/pdf')
            ->setFilePath('var/uploads/documents/abc123.pdf');

        $this->assertEquals('lab_result', $document->getType());
        $this->assertEquals('Bilan sanguin', $document->getTitle());
        $this->assertEquals('bilan.pdf', $document->getOriginalName());
        $this->assertEquals('application/pdf', $document->getMimeType());
        $this->assertEquals('var/uploads/documents/abc123.pdf', $document->getFilePath());
    }

    public function testBase64ContentIsWriteOnlyField(): void
    {
        $document = new Document();
        $this->assertNull($document->getBase64Content());

        $document->setBase64Content('data:application/pdf;base64,JVBERi0xLjQK');
        $this->assertEquals('data:application/pdf;base64,JVBERi0xLjQK', $document->getBase64Content());
    }

    public function testUploadedAtSetterAndNullability(): void
    {
        $document = new Document();
        $this->assertNull($document->getUploadedAt());

        $date = new \DateTime('2026-03-01');
        $document->setUploadedAt($date);
        $this->assertSame($date, $document->getUploadedAt());

        $document->setUploadedAt(null);
        $this->assertNull($document->getUploadedAt());
    }

    public function testPatientRelation(): void
    {
        $document = new Document();
        $patient = new Patient();
        $patient->setLastname('Dupont')->setFirstname('Jean');

        $document->setPatient($patient);
        $this->assertSame($patient, $document->getPatient());
    }

    public function testUploadedByRelationIsNullable(): void
    {
        $document = new Document();
        $user = new User();
        $user->setLogin('inf.test')->setLastname('Test')->setFirstname('Nurse')->setPassword('hashed');

        $document->setUploadedBy($user);
        $this->assertSame($user, $document->getUploadedBy());

        $document->setUploadedBy(null);
        $this->assertNull($document->getUploadedBy());
    }
}
