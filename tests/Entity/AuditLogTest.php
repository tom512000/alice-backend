<?php

namespace App\Tests\Entity;

use App\Entity\AuditLog;
use PHPUnit\Framework\TestCase;

class AuditLogTest extends TestCase
{
    public function testConstructorSetsCreatedAt(): void
    {
        $auditLog = new AuditLog();
        $this->assertInstanceOf(\DateTimeImmutable::class, $auditLog->getCreatedAt());
        $this->assertLessThanOrEqual(2, (new \DateTimeImmutable())->getTimestamp() - $auditLog->getCreatedAt()->getTimestamp());
    }

    public function testSettersAndGetters(): void
    {
        $auditLog = new AuditLog();
        $createdAt = new \DateTimeImmutable('2024-01-01 10:00:00');
        $auditLog
            ->setAction(AuditLog::ACTION_UPDATE)
            ->setEntityClass('Patient')
            ->setEntityId(42)
            ->setUsername('dr.martin')
            ->setChanges(['lastname' => ['Dupont', 'Durand']])
            ->setIpAddress('127.0.0.1')
            ->setCreatedAt($createdAt);

        $this->assertEquals('update', $auditLog->getAction());
        $this->assertEquals('Patient', $auditLog->getEntityClass());
        $this->assertEquals(42, $auditLog->getEntityId());
        $this->assertEquals('dr.martin', $auditLog->getUsername());
        $this->assertEquals(['lastname' => ['Dupont', 'Durand']], $auditLog->getChanges());
        $this->assertEquals('127.0.0.1', $auditLog->getIpAddress());
        $this->assertSame($createdAt, $auditLog->getCreatedAt());
    }

    public function testActionConstants(): void
    {
        $this->assertEquals('create', AuditLog::ACTION_CREATE);
        $this->assertEquals('update', AuditLog::ACTION_UPDATE);
        $this->assertEquals('delete', AuditLog::ACTION_DELETE);
        $this->assertEquals('read', AuditLog::ACTION_READ);
    }

    public function testEntityIdAndUsernameAreNullable(): void
    {
        $auditLog = new AuditLog();
        $auditLog->setEntityId(null)->setUsername(null)->setChanges(null)->setIpAddress(null);

        $this->assertNull($auditLog->getEntityId());
        $this->assertNull($auditLog->getUsername());
        $this->assertNull($auditLog->getChanges());
        $this->assertNull($auditLog->getIpAddress());
    }
}
