<?php

namespace App\Tests\Entity;

use App\Entity\Bed;
use App\Entity\Room;
use App\Entity\Stay;
use PHPUnit\Framework\TestCase;

class BedTest extends TestCase
{
    public function testDefaultCollectionIsEmpty(): void
    {
        $bed = new Bed();
        $this->assertCount(0, $bed->getStays());
    }

    public function testSettersAndGetters(): void
    {
        $bed = new Bed();
        $room = new Room();
        $room->setName('Chambre 101');

        $bed->setLabel('Lit A')->setRoom($room);

        $this->assertEquals('Lit A', $bed->getLabel());
        $this->assertSame($room, $bed->getRoom());

        $bed->setRoom(null);
        $this->assertNull($bed->getRoom());
    }

    public function testStatusIsFreeWhenNoStays(): void
    {
        $bed = new Bed();
        $this->assertEquals('free', $bed->getStatus());
        $this->assertNull($bed->getCurrentStay());
    }

    public function testStatusIsFreeWhenOnlyPastStays(): void
    {
        $bed = new Bed();
        $pastStay = new Stay();
        $pastStay->setStartDate(new \DateTime('-10 days'))->setEndDate(new \DateTime('-1 day'));
        $bed->getStays()->add($pastStay);

        $this->assertEquals('free', $bed->getStatus());
        $this->assertNull($bed->getCurrentStay());
    }

    public function testStatusIsOccupiedWhenStayIsOngoing(): void
    {
        $bed = new Bed();
        $ongoingStay = new Stay();
        $ongoingStay->setStartDate(new \DateTime('-1 day'));
        $bed->getStays()->add($ongoingStay);

        $this->assertEquals('occupied', $bed->getStatus());
        $this->assertSame($ongoingStay, $bed->getCurrentStay());
    }

    public function testStatusIsReservedWhenStayIsInTheFuture(): void
    {
        $bed = new Bed();
        $futureStay = new Stay();
        $futureStay->setStartDate(new \DateTime('+5 days'));
        $bed->getStays()->add($futureStay);

        $this->assertEquals('reserved', $bed->getStatus());
        $this->assertSame($futureStay, $bed->getCurrentStay());
    }

    public function testStatusIsOccupiedWhenBothReservedAndOngoingStaysExist(): void
    {
        $bed = new Bed();
        $futureStay = new Stay();
        $futureStay->setStartDate(new \DateTime('+5 days'));
        $ongoingStay = new Stay();
        $ongoingStay->setStartDate(new \DateTime('-1 day'));

        $bed->getStays()->add($futureStay);
        $bed->getStays()->add($ongoingStay);

        $this->assertEquals('occupied', $bed->getStatus());
    }

    public function testCurrentStayPicksTheClosestUpcomingStay(): void
    {
        $bed = new Bed();
        $farStay = new Stay();
        $farStay->setStartDate(new \DateTime('+10 days'));
        $closeStay = new Stay();
        $closeStay->setStartDate(new \DateTime('+2 days'));

        $bed->getStays()->add($farStay);
        $bed->getStays()->add($closeStay);

        $this->assertSame($closeStay, $bed->getCurrentStay());
    }
}
