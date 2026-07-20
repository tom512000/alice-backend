<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Service\TotpService;
use Doctrine\ORM\EntityManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Encoder\JWTEncoderInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Exception\JWTDecodeFailureException;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Gestion de la double authentification (2FA / TOTP).
 *
 * `setup`/`enable`/`verify`/`disable` sont sous le firewall /api (utilisateur déjà
 * authentifié par JWT) et gèrent la configuration du compte. `loginVerify` est en
 * PUBLIC_ACCESS (voir security.yaml) : elle valide le second facteur pour un login
 * en cours et échange le jeton de pré-authentification contre un vrai JWT
 * (voir TwoFactorLoginSuccessListener / TwoFactorPendingJwtListener).
 */
#[Route('/api/2fa')]
class TwoFactorController extends AbstractController
{
    public function __construct(
        private readonly TotpService $totp,
        private readonly EntityManagerInterface $em,
        private readonly JWTTokenManagerInterface $jwtManager,
        private readonly JWTEncoderInterface $jwtEncoder,
        private readonly UserRepository $userRepository,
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

    /**
     * Étape 2 du login quand la 2FA est activée : échange {preAuthToken, code}
     * contre un vrai JWT. Public (voir security.yaml) car l'utilisateur n'est pas
     * encore authentifié à ce stade.
     */
    #[Route('/login-verify', methods: ['POST'])]
    public function loginVerify(Request $request): JsonResponse
    {
        $payload = json_decode($request->getContent() ?: '{}', true);
        $payload = is_array($payload) ? $payload : [];
        $preAuthToken = (string) ($payload['preAuthToken'] ?? '');
        $code = trim((string) ($payload['code'] ?? ''));

        try {
            $claims = $this->jwtEncoder->decode($preAuthToken);
        } catch (JWTDecodeFailureException) {
            $claims = false;
        }

        if (!is_array($claims) || empty($claims['2fa_pending'])) {
            return new JsonResponse(['message' => 'Jeton de pré-authentification invalide ou expiré.'], Response::HTTP_UNAUTHORIZED);
        }

        $user = $this->userRepository->findOneBy(['login' => $claims['username'] ?? null]);
        if (!$user instanceof User || !$user->isTotpEnabled() || !$user->getTotpSecret()) {
            return new JsonResponse(['message' => 'Jeton de pré-authentification invalide ou expiré.'], Response::HTTP_UNAUTHORIZED);
        }

        if (!$this->totp->verify($user->getTotpSecret(), $code)) {
            return new JsonResponse(['message' => 'Code invalide.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return new JsonResponse(['token' => $this->jwtManager->create($user)]);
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
