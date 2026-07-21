<?php

namespace App\Message;

final class ExamResultReadyMessage
{
    public function __construct(
        private readonly int $medicalExamId,
    ) {}

    public function getMedicalExamId(): int
    {
        return $this->medicalExamId;
    }
}
