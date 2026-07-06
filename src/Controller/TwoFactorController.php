<?php

namespace App\Controller;

use App\Entity\User;
use App\Service\TotpService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Gestion de la double authentification (2FA / TOTP) du compte connecté.
 *
 * Ces endpoints sont sous le firewall /api : l'utilisateur est donc déjà authentifié
 * par JWT. La 2FA est ici en "step-up" applicatif (vérification après login).
 * NOTE : lier la vérification TOTP directement au firewall de login (blocage tant que
 * le second facteur n'est pas fourni) reste l'étape à compléter pour un enforcement fort.
 */
#[Route('/api/2fa')]
class TwoFactorController extends AbstractController
{
    public function __construct(
        private readonly TotpService $totp,
        private readonly EntityManagerInterface $em,
    ) {}

    /** Démarre la configuration : génère un secret et renvoie l'URI otpauth (à afficher en QR code). */
    #[Route('/setup', methods: ['POST'])]
    public function setup(): JsonResponse
    {
        $user = $this->requireUser();

        $secret = $this->totp->generateSecret();
        $user->setTotpSecret($secret);
        $user->setTotpEnabled(false);
        $this->em->flush();

        return new JsonResponse([
            'secret' => $secret,
            'otpauthUri' => $this->totp->getProvisioningUri($secret, $user->getUserIdentifier()),
        ]);
    }

    /** Active la 2FA après vérification d'un premier code généré par l'application. */
    #[Route('/enable', methods: ['POST'])]
    public function enable(Request $request): JsonResponse
    {
        $user = $this->requireUser();
        $code = $this->extractCode($request);

        if (!$user->getTotpSecret()) {
            return new JsonResponse(['message' => 'Aucune configuration 2FA en cours. Appelez /setup d\'abord.'], Response::HTTP_BAD_REQUEST);
        }
        if (!$this->totp->verify($user->getTotpSecret(), $code)) {
            return new JsonResponse(['message' => 'Code invalide.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $user->setTotpEnabled(true);
        $this->em->flush();

        return new JsonResponse(['enabled' => true]);
    }

    /** Vérifie un code TOTP pour le compte connecté (étape de step-up au login). */
    #[Route('/verify', methods: ['POST'])]
    public function verify(Request $request): JsonResponse
    {
        $user = $this->requireUser();
        $code = $this->extractCode($request);

        if (!$user->isTotpEnabled() || !$user->getTotpSecret()) {
            return new JsonResponse(['message' => 'La 2FA n\'est pas activée pour ce compte.'], Response::HTTP_BAD_REQUEST);
        }

        $verified = $this->totp->verify($user->getTotpSecret(), $code);

        return new JsonResponse(['verified' => $verified], $verified ? Response::HTTP_OK : Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    /** Désactive la 2FA (nécessite un code valide). */
    #[Route('/disable', methods: ['POST'])]
    public function disable(Request $request): JsonResponse
    {
        $user = $this->requireUser();
        $code = $this->extractCode($request);

        if ($user->isTotpEnabled() && $user->getTotpSecret() && !$this->totp->verify($user->getTotpSecret(), $code)) {
            return new JsonResponse(['message' => 'Code invalide.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $user->setTotpEnabled(false);
        $user->setTotpSecret(null);
        $this->em->flush();

        return new JsonResponse(['enabled' => false]);
    }

    private function requireUser(): User
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }
        return $user;
    }

    private function extractCode(Request $request): string
    {
        $payload = json_decode($request->getContent() ?: '{}', true);
        return is_array($payload) ? trim((string) ($payload['code'] ?? '')) : '';
    }
}
