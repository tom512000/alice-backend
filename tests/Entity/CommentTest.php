<?php

namespace App\Tests\Entity;

use App\Entity\Comment;
use App\Entity\Consultation;
use App\Entity\Patient;
use App\Entity\User;
use PHPUnit\Framework\TestCase;

class CommentTest extends TestCase
{
    public function testSettersAndGetters(): void
    {
        $comment = new Comment();
        $writtenAt = new \DateTime('2024-03-01 09:30:00');

        $comment
            ->setWrittenAt($writtenAt)
            ->setContent('Le patient se porte mieux.');

        $this->assertSame($writtenAt, $comment->getWrittenAt());
        $this->assertEquals('Le patient se porte mieux.', $comment->getContent());
    }

    public function testPatientRelation(): void
    {
        $comment = new Comment();
        $patient = new Patient();
        $patient->setLastname('Dupont')->setFirstname('Jean');

        $comment->setPatient($patient);
        $this->assertSame($patient, $comment->getPatient());

        $comment->setPatient(null);
        $this->assertNull($comment->getPatient());
    }

    public function testConsultationRelationIsNullable(): void
    {
        $comment = new Comment();
        $consultation = new Consultation();

        $comment->setConsultation($consultation);
        $this->assertSame($consultation, $comment->getConsultation());

        $comment->setConsultation(null);
        $this->assertNull($comment->getConsultation());
    }

    public function testAuthorRelationIsNullable(): void
    {
        $comment = new Comment();
        $author = new User();
        $author->setLogin('inf.bernard')->setLastname('Bernard')->setFirstname('Infirmière')->setPassword('hashed');

        $comment->setAuthor($author);
        $this->assertSame($author, $comment->getAuthor());

        $comment->setAuthor(null);
        $this->assertNull($comment->getAuthor());
    }
}
