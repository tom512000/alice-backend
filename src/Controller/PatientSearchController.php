<?php

namespace App\Controller;

use App\Entity\Patient;
use App\Repository\PatientRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Recherche patient globale (accueil/urgences) : tape un nom depuis n'importe où
 * dans l'app, résultat allégé (pas de groupes de sérialisation patient:read).
 * Chemin frère de /api/patients (pas imbriqué dessous) pour ne jamais entrer en
 * collision avec le routing dynamique d'API Platform sur la collection Patient
 * — même logique que StaffDirectoryController vis-à-vis de /api/users.
 */
#[Route('/api/patient-search')]
class PatientSearchController extends AbstractController
{
    public function __construct(private readonly PatientRepository $patients) {}

    #[Route('', methods: ['GET'])]
    public function search(Request $request): JsonResponse
    {
        $q = trim((string) $request->query->get('q', ''));

        if (mb_strlen($q) < 2) {
            return new JsonResponse([]);
        }

        $like = '%' . mb_strtolower($q) . '%';

        $patients = $this->patients->createQueryBuilder('p')
            ->where('LOWER(p.firstname) LIKE :q')
            ->orWhere('LOWER(p.lastname) LIKE :q')
            ->orWhere('LOWER(CONCAT(p.firstname, \' \', p.lastname)) LIKE :q')
            ->setParameter('q', $like)
            ->orderBy('p.lastname', 'ASC')
            ->addOrderBy('p.firstname', 'ASC')
            ->setMaxResults(8)
            ->getQuery()
            ->getResult();

        $data = array_map(static fn (Patient $p): array => [
            'id' => $p->getId(),
            'firstname' => $p->getFirstname(),
            'lastname' => $p->getLastname(),
            'birthdate' => $p->getBirthdate()?->format('Y-m-d'),
            'nss' => $p->getNss(),
        ], $patients);

        return new JsonResponse($data);
    }
}
