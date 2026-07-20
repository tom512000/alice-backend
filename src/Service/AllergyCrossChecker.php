<?php

namespace App\Service;

use App\Entity\Patient;
use App\Entity\Treatment;

/**
 * Détecte les conflits entre les médicaments d'une prescription et les allergies connues
 * du patient. Le référentiel Allergy étant nominatif (pas de lien structuré vers Medicine),
 * la correspondance est textuelle : on rapproche le libellé de l'allergie du nom / de la DCI
 * du médicament. C'est une aide à la décision, pas un contrôle exhaustif d'interactions.
 */
class AllergyCrossChecker
{
    /**
     * @param iterable<Treatment> $treatments
     * @return list<array{allergy: string, medicine: string}> conflits détectés
     */
    public function check(Patient $patient, iterable $treatments): array
    {
        $allergyTerms = [];
        foreach ($patient->getAllergies() as $allergy) {
            $term = $this->normalize((string) $allergy->getName());
            if ($term !== '') {
                $allergyTerms[$allergy->getName()] = $term;
            }
        }

        if ($allergyTerms === []) {
            return [];
        }

        $conflicts = [];
        foreach ($treatments as $treatment) {
            foreach ($treatment->getMedicines() as $medicine) {
                $haystacks = array_filter([
                    $this->normalize((string) $medicine->getName()),
                    $this->normalize((string) $medicine->getDci()),
                ]);

                foreach ($allergyTerms as $label => $term) {
                    foreach ($haystacks as $haystack) {
                        if ($haystack !== '' && str_contains($haystack, $term)) {
                            $conflicts[$label . '|' . $medicine->getName()] = [
                                'allergy' => (string) $label,
                                'medicine' => (string) $medicine->getName(),
                            ];
                        }
                    }
                }
            }
        }

        return array_values($conflicts);
    }

    private function normalize(string $value): string
    {
        $value = mb_strtolower(trim($value));
        // Translittération best-effort des accents pour un rapprochement plus robuste.
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
        return $ascii !== false ? $ascii : $value;
    }
}
