<?php

namespace App\Tests\Entity;

use App\Entity\Holiday;
use App\Entity\User;
use PHPUnit\Framework\TestCase;

class HolidayTest extends TestCase
{
    public function testSettersAndGetters(): void
    {
        $holiday = new Holiday();
        $startDate = new \DateTime('2026-08-01');
        $endDate = new \DateTime('2026-08-15');
        $holiday
            ->setStartDate($startDate)
            ->setEndDate($endDate)
            ->setStatus('approved');

        $this->assertSame($startDate, $holiday->getStartDate());
        $this->assertSame($endDate, $holiday->getEndDate());
        $this->assertEquals('approved', $holiday->getStatus());
    }

    public function testUserRelationIsNullable(): void
    {
        $holiday = new Holiday();
        $user = new User();
        $user->setLogin('dr.test')->setLastname('Test')->setFirstname('Doctor')->setPassword('hashed');

        $holiday->setUser($user);
        $this->assertSame($user, $holiday->getUser());

        $holiday->setUser(null);
        $this->assertNull($holiday->getUser());
    }
}
