<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Annuaire du personnel pour l'organigramme : liste allégée (identité, rôle,
 * service, spécialité, numéro) accessible à TOUS les rôles authentifiés — là où
 * la collection /api/users est réservée aux admins/médecins. Lecture seule,
 * n'expose ni login, ni secret 2FA, ni relations métier.
 */
#[Route('/api/staff')]
class StaffDirectoryController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $em) {}

    #[Route('/directory', methods: ['GET'])]
    public function directory(): JsonResponse
    {
        $users = $this->em->getRepository(User::class)
            ->findBy([], ['lastname' => 'ASC', 'firstname' => 'ASC']);

        $data = array_map(static function (User $u): array {
            $service = $u->getService();
            $specialty = $u->getSpecialty();

            return [
                'id' => $u->getId(),
                'firstname' => $u->getFirstname(),
                'lastname' => $u->getLastname(),
                'roles' => $u->getRoles(),
                'number' => $u->getNumber(),
                'phone' => $u->getPhone(),
                'gender' => $u->getGender(),
                'service' => $service ? ['id' => $service->getId(), 'name' => $service->getServiceName()] : null,
                'specialty' => $specialty ? ['id' => $specialty->getId(), 'name' => $specialty->getName()] : null,
            ];
        }, $users);

        return new JsonResponse($data);
    }
}
