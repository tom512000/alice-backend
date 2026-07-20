<?php

namespace App\Tests\Entity;

use App\Entity\Observation;
use App\Entity\Stay;
use App\Entity\User;
use PHPUnit\Framework\TestCase;

class ObservationTest extends TestCase
{
    public function testSettersAndGetters(): void
    {
        $observation = new Observation();
        $observationDate = new \DateTime('2024-02-01 10:00:00');

        $observation
            ->setObservationDate($observationDate)
            ->setNote('Patient stable, constantes normales');

        $this->assertSame($observationDate, $observation->getObservationDate());
        $this->assertEquals('Patient stable, constantes normales', $observation->getNote());
    }

    public function testStayRelationIsNullable(): void
    {
        $observation = new Observation();
        $stay = new Stay();

        $observation->setStay($stay);
        $this->assertSame($stay, $observation->getStay());

        $observation->setStay(null);
        $this->assertNull($observation->getStay());
    }

    public function testUserRelation(): void
    {
        $observation = new Observation();
        $user = new User();
        $user->setLogin('inf.test')->setLastname('Test')->setFirstname('Nurse')->setPassword('hashed');

        $observation->setUser($user);
        $this->assertSame($user, $observation->getUser());
    }
}
