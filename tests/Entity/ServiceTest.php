<?php

namespace App\Tests\Entity;

use App\Entity\Service;
use App\Entity\Stay;
use App\Entity\User;
use PHPUnit\Framework\TestCase;

class ServiceTest extends TestCase
{
    public function testDefaultCollectionsAreEmpty(): void
    {
        $service = new Service();
        $this->assertCount(0, $service->getUsers());
        $this->assertCount(0, $service->getStays());
    }

    public function testSettersAndGetters(): void
    {
        $service = new Service();
        $service->setServiceName('Cardiologie');

        $this->assertEquals('Cardiologie', $service->getServiceName());
    }

    public function testAddAndRemoveUserSynchronizesInverseSide(): void
    {
        $service = new Service();
        $user = new User();
        $user->setLogin('dr.test')->setLastname('Test')->setFirstname('Doctor')->setPassword('hashed');

        $service->addUser($user);
        $this->assertCount(1, $service->getUsers());
        $this->assertTrue($service->getUsers()->contains($user));
        $this->assertSame($service, $user->getService());

        $service->addUser($user);
        $this->assertCount(1, $service->getUsers(), 'Adding the same user twice should not duplicate it');

        $service->removeUser($user);
        $this->assertCount(0, $service->getUsers());
        $this->assertNull($user->getService());
    }

    public function testAddAndRemoveStaySynchronizesInverseSide(): void
    {
        $service = new Service();
        $stay = new Stay();

        $service->addStay($stay);
        $this->assertCount(1, $service->getStays());
        $this->assertTrue($service->getStays()->contains($stay));
        $this->assertSame($service, $stay->getService());

        $service->addStay($stay);
        $this->assertCount(1, $service->getStays(), 'Adding the same stay twice should not duplicate it');

        $service->removeStay($stay);
        $this->assertCount(0, $service->getStays());
        $this->assertNull($stay->getService());
    }
}
