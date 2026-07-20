<?php

namespace App\Tests\Entity;

use App\Entity\Icd10Code;
use PHPUnit\Framework\TestCase;

class Icd10CodeTest extends TestCase
{
    public function testSettersAndGetters(): void
    {
        $icd10Code = new Icd10Code();
        $icd10Code
            ->setCode('E11.9')
            ->setLabel('Diabète sucré non insulino-dépendant, sans complication')
            ->setChapter('IV — Maladies endocriniennes');

        $this->assertEquals('E11.9', $icd10Code->getCode());
        $this->assertEquals('Diabète sucré non insulino-dépendant, sans complication', $icd10Code->getLabel());
        $this->assertEquals('IV — Maladies endocriniennes', $icd10Code->getChapter());
    }

    public function testChapterIsNullable(): void
    {
        $icd10Code = new Icd10Code();
        $this->assertNull($icd10Code->getChapter());

        $icd10Code->setChapter('IV — Maladies endocriniennes');
        $this->assertEquals('IV — Maladies endocriniennes', $icd10Code->getChapter());

        $icd10Code->setChapter(null);
        $this->assertNull($icd10Code->getChapter());
    }
}
