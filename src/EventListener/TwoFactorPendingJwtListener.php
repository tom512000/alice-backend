<?php

namespace App\EventListener;

use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTDecodedEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Events;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/**
 * Rejette au niveau du firewall /api tout JWT portant le claim `2fa_pending` :
 * un jeton de pré-authentification (émis par TwoFactorLoginSuccessListener en attente
 * du code TOTP) ne doit jamais pouvoir servir de jeton d'accès aux ressources.
 *
 * Ne s'applique qu'à l'authentification via le firewall (JWTManager::decode()) :
 * la validation manuelle du jeton dans TwoFactorController::loginVerify() passe par
 * JWTEncoderInterface::decode() directement, qui ne déclenche pas cet événement.
 */
#[AsEventListener(event: Events::JWT_DECODED)]
class TwoFactorPendingJwtListener
{
    public function __invoke(JWTDecodedEvent $event): void
    {
        if (!empty($event->getPayload()['2fa_pending'])) {
            $event->markAsInvalid();
        }
    }
}
