<?php

namespace App\Tests\Entity;

use App\Entity\Take;
use App\Entity\Treatment;
use PHPUnit\Framework\TestCase;

class TakeTest extends TestCase
{
    public function testSettersAndGetters(): void
    {
        $take = new Take();
        $datetime = new \DateTime('2026-08-01 08:00:00');

        $take->setDatetime($datetime);

        $this->assertSame($datetime, $take->getDatetime());
    }

    public function testTreatmentRelation(): void
    {
        $take = new Take();
        $treatment = new Treatment();
        $treatment->setName('Paracétamol 1g');

        $take->setTreatment($treatment);
        $this->assertSame($treatment, $take->getTreatment());

        $take->setTreatment(null);
        $this->assertNull($take->getTreatment());
    }
}
