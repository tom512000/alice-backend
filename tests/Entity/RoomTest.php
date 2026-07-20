<?php

namespace App\Tests\Entity;

use App\Entity\Bed;
use App\Entity\Room;
use App\Entity\Service;
use PHPUnit\Framework\TestCase;

class RoomTest extends TestCase
{
    public function testDefaults(): void
    {
        $room = new Room();
        $this->assertCount(0, $room->getBeds());
        $this->assertEquals(0, $room->getPositionX());
        $this->assertEquals(0, $room->getPositionY());
        $this->assertEquals(160, $room->getWidth());
        $this->assertEquals(110, $room->getHeight());
    }

    public function testSettersAndGetters(): void
    {
        $room = new Room();
        $room
            ->setName('Chambre 101')
            ->setPositionX(50)
            ->setPositionY(80)
            ->setWidth(200)
            ->setHeight(150);

        $this->assertEquals('Chambre 101', $room->getName());
        $this->assertEquals(50, $room->getPositionX());
        $this->assertEquals(80, $room->getPositionY());
        $this->assertEquals(200, $room->getWidth());
        $this->assertEquals(150, $room->getHeight());
    }

    public function testServiceRelation(): void
    {
        $room = new Room();
        $service = new Service();
        $service->setServiceName('Cardiologie');

        $room->setService($service);
        $this->assertSame($service, $room->getService());
    }

    public function testAddAndRemoveBedSynchronizesInverseSide(): void
    {
        $room = new Room();
        $bed = new Bed();
        $bed->setLabel('Lit A');

        $room->addBed($bed);
        $this->assertCount(1, $room->getBeds());
        $this->assertTrue($room->getBeds()->contains($bed));
        $this->assertSame($room, $bed->getRoom());

        $room->addBed($bed);
        $this->assertCount(1, $room->getBeds(), 'Adding the same bed twice should not duplicate it');

        $room->removeBed($bed);
        $this->assertCount(0, $room->getBeds());
        $this->assertNull($bed->getRoom());
    }
}
