<?php

namespace App\EventListener;

use App\Entity\User;
use Lexik\Bundle\JWTAuthenticationBundle\Event\AuthenticationSuccessEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Events;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/**
 * Intercepte la réponse de POST /api/login_check : si le compte a la 2FA activée,
 * remplace le JWT complet par un jeton de pré-authentification de courte durée
 * (claim `2fa_pending`). Le client doit ensuite valider un code TOTP sur
 * POST /api/2fa/login-verify pour obtenir le vrai JWT.
 *
 * Le claim `2fa_pending` est aussi rejeté par TwoFactorPendingJwtListener s'il est
 * présenté au firewall /api : ce jeton ne donne donc jamais accès aux ressources.
 */
#[AsEventListener(event: Events::AUTHENTICATION_SUCCESS)]
class TwoFactorLoginSuccessListener
{
    private const PENDING_TOKEN_TTL = 300;

    public function __construct(
        private readonly JWTTokenManagerInterface $jwtManager,
    ) {}

    public function __invoke(AuthenticationSuccessEvent $event): void
    {
        $user = $event->getUser();
        if (!$user instanceof User || !$user->isTotpEnabled()) {
            return;
        }

        $preAuthToken = $this->jwtManager->createFromPayload($user, [
            '2fa_pending' => true,
            'exp' => time() + self::PENDING_TOKEN_TTL,
        ]);

        $event->setData([
            'requires2fa' => true,
            'preAuthToken' => $preAuthToken,
        ]);
    }
}
