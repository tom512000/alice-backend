<?php

namespace App\Controller;

use App\Entity\Patient;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Exporte un patient au format FHIR R4 (ressource "Patient"), pour l'interopérabilité
 * avec d'autres systèmes de santé. Export minimal et normalisé (identifiants, nom,
 * genre, naissance, contact, adresse). Pas d'appel externe : simple transformation.
 */
class PatientFhirController extends AbstractController
{
    public function __invoke(Patient $data): Response
    {
        $resource = [
            'resourceType' => 'Patient',
            'id' => (string) $data->getId(),
            'identifier' => $this->buildIdentifiers($data),
            'active' => true,
            'name' => [[
                'use' => 'official',
                'family' => $data->getLastname(),
                'given' => array_filter([$data->getFirstname()]),
            ]],
            'gender' => $this->mapGender($data->getGender()),
            'birthDate' => $data->getBirthdate()?->format('Y-m-d'),
            'telecom' => $this->buildTelecom($data),
            'address' => $this->buildAddress($data),
        ];

        // On retire les clés vides pour un export FHIR propre.
        $resource = array_filter($resource, static fn ($v) => $v !== null && $v !== []);

        return new JsonResponse($resource, Response::HTTP_OK, [
            'Content-Type' => 'application/fhir+json',
        ]);
    }

    /** @return list<array<string, mixed>> */
    private function buildIdentifiers(Patient $patient): array
    {
        $identifiers = [];

        if ($patient->getInsMatricule()) {
            $identifiers[] = [
                'use' => 'official',
                'system' => 'urn:oid:' . ($patient->getInsOid() ?: '1.2.250.1.213.1.4.8'),
                'value' => $patient->getInsMatricule(),
                'type' => ['text' => 'INS'],
            ];
        }

        if ($patient->getNss()) {
            $identifiers[] = [
                'use' => 'secondary',
                'system' => 'urn:oid:1.2.250.1.213.1.4.10',
                'value' => $patient->getNss(),
                'type' => ['text' => 'NSS'],
            ];
        }

        return $identifiers;
    }

    private function mapGender(?string $gender): ?string
    {
        return match ($gender) {
            'M' => 'male',
            'F' => 'female',
            'O' => 'other',
            default => 'unknown',
        };
    }

    /** @return list<array<string, mixed>> */
    private function buildTelecom(Patient $patient): array
    {
        $telecom = [];
        if ($patient->getPhoneNumber()) {
            $telecom[] = ['system' => 'phone', 'value' => $patient->getPhoneNumber(), 'use' => 'home'];
        }
        if ($patient->getEmail()) {
            $telecom[] = ['system' => 'email', 'value' => $patient->getEmail()];
        }
        return $telecom;
    }

    /** @return list<array<string, mixed>> */
    private function buildAddress(Patient $patient): array
    {
        if (!$patient->getStreet() && !$patient->getCity() && !$patient->getPostalCode()) {
            return [];
        }
        return [array_filter([
            'use' => 'home',
            'line' => array_filter([$patient->getStreet()]),
            'city' => $patient->getCity(),
            'postalCode' => $patient->getPostalCode(),
            'country' => 'FR',
        ], static fn ($v) => $v !== null && $v !== [])];
    }
}
