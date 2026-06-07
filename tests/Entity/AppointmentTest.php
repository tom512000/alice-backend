<?php

namespace App\Tests\Entity;

use App\Entity\Appointment;
use App\Entity\Patient;
use App\Entity\User;
use PHPUnit\Framework\TestCase;

class AppointmentTest extends TestCase
{
    public function testDefaultStatus(): void
    {
        $appointment = new Appointment();
        $this->assertEquals('scheduled', $appointment->getStatus());
    }

    public function testSettersAndGetters(): void
    {
        $patient = new Patient();
        $doctor = new User();
        $scheduledAt = new \DateTime('2026-06-15 10:00:00');

        $appointment = new Appointment();
        $appointment
            ->setPatient($patient)
            ->setDoctor($doctor)
            ->setScheduledAt($scheduledAt)
            ->setDurationMinutes(30)
            ->setReason('Bilan annuel')
            ->setStatus('scheduled')
            ->setNotes('Patient à prévenir 24h avant');

        $this->assertSame($patient, $appointment->getPatient());
        $this->assertSame($doctor, $appointment->getDoctor());
        $this->assertEquals($scheduledAt, $appointment->getScheduledAt());
        $this->assertEquals(30, $appointment->getDurationMinutes());
        $this->assertEquals('Bilan annuel', $appointment->getReason());
        $this->assertEquals('scheduled', $appointment->getStatus());
        $this->assertEquals('Patient à prévenir 24h avant', $appointment->getNotes());
    }

    public function testStatusTransitions(): void
    {
        $appointment = new Appointment();

        foreach (['scheduled', 'completed', 'cancelled', 'no_show'] as $status) {
            $appointment->setStatus($status);
            $this->assertEquals($status, $appointment->getStatus());
        }
    }
}
