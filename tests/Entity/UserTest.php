<?php

namespace App\Tests\Entity;

use App\Entity\User;
use PHPUnit\Framework\TestCase;

class UserTest extends TestCase
{
    public function testRolesAlwaysIncludeRoleUser(): void
    {
        $user = new User();
        $user->setRoles(['ROLE_DOCTOR']);

        $roles = $user->getRoles();
        $this->assertContains('ROLE_USER', $roles);
        $this->assertContains('ROLE_DOCTOR', $roles);
    }

    public function testRolesAreUnique(): void
    {
        $user = new User();
        $user->setRoles(['ROLE_USER', 'ROLE_USER']);

        $this->assertCount(1, $user->getRoles());
    }

    public function testEraseCredentialsClearsPlainPassword(): void
    {
        $user = new User();
        $user->setPlainPassword('mysecretpassword');
        $this->assertEquals('mysecretpassword', $user->getPlainPassword());

        $user->eraseCredentials();
        $this->assertNull($user->getPlainPassword());
    }

    public function testGetUserIdentifierReturnsLogin(): void
    {
        $user = new User();
        $user->setLogin('dr.martin');
        $this->assertEquals('dr.martin', $user->getUserIdentifier());
    }

    public function testDefaultCollectionsAreEmpty(): void
    {
        $user = new User();
        $this->assertCount(0, $user->getConsultations());
        $this->assertCount(0, $user->getPrescriptions());
        $this->assertCount(0, $user->getObservations());
        $this->assertCount(0, $user->getHolidays());
    }
}
