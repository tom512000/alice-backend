<?php

namespace App\Message;

final class AllergyOverrideAlertMessage
{
    /** @param list<array{allergy: string, medicine: string}> $conflicts */
    public function __construct(
        private readonly int $prescriptionId,
        private readonly ?int $prescriberId,
        private readonly array $conflicts,
    ) {}

    public function getPrescriptionId(): int
    {
        return $this->prescriptionId;
    }

    public function getPrescriberId(): ?int
    {
        return $this->prescriberId;
    }

    /** @return list<array{allergy: string, medicine: string}> */
    public function getConflicts(): array
    {
        return $this->conflicts;
    }
}
