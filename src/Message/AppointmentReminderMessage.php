<?php

namespace App\Message;

final class AppointmentReminderMessage
{
    public function __construct(
        private readonly int $appointmentId,
    ) {}

    public function getAppointmentId(): int
    {
        return $this->appointmentId;
    }
}
