<?php

namespace App\Tests\Entity;

use App\Entity\Specialty;
use App\Entity\User;
use PHPUnit\Framework\TestCase;

class SpecialtyTest extends TestCase
{
    public function testDefaultCollectionsAreEmpty(): void
    {
        $specialty = new Specialty();
        $this->assertCount(0, $specialty->getUsers());
    }

    public function testSettersAndGetters(): void
    {
        $specialty = new Specialty();
        $specialty->setName('Cardiologie');

        $this->assertEquals('Cardiologie', $specialty->getName());
    }

    public function testAddAndRemoveUserSynchronizesInverseSide(): void
    {
        $specialty = new Specialty();
        $user = new User();
        $user->setLogin('dr.test')->setLastname('Test')->setFirstname('Doctor')->setPassword('hashed');

        $specialty->addUser($user);
        $this->assertCount(1, $specialty->getUsers());
        $this->assertTrue($specialty->getUsers()->contains($user));
        $this->assertSame($specialty, $user->getSpecialty());

        $specialty->addUser($user);
        $this->assertCount(1, $specialty->getUsers(), 'Adding the same user twice should not duplicate it');

        $specialty->removeUser($user);
        $this->assertCount(0, $specialty->getUsers());
        $this->assertNull($user->getSpecialty());
    }
}
