<?php

namespace App\EventListener;

use App\Entity\AuditLog;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Journalise les accès en LECTURE aux dossiers sensibles (consultation d'un item).
 * Sur un DPI, la traçabilité doit couvrir les consultations, pas seulement les écritures :
 * un accès non justifié à un dossier patient est en soi un événement à tracer.
 */
#[AsEventListener(event: KernelEvents::RESPONSE)]
class AuditAccessListener
{
    /** Entités dont la lecture unitaire est tracée (données de santé). */
    private const SENSITIVE = [
        'App\\Entity\\Patient',
        'App\\Entity\\Consultation',
        'App\\Entity\\Diagnosis',
        'App\\Entity\\Document',
        'App\\Entity\\Prescription',
        'App\\Entity\\MedicalExam',
        'App\\Entity\\MedicalHistory',
        'App\\Entity\\Observation',
        'App\\Entity\\Stay',
        'App\\Entity\\SurgicalOperation',
    ];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly Security $security,
    ) {}

    public function __invoke(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        if ($request->getMethod() !== 'GET') {
            return;
        }

        $status = $event->getResponse()->getStatusCode();
        if ($status < 200 || $status >= 300) {
            return;
        }

        $resourceClass = $request->attributes->get('_api_resource_class');
        $id = $request->attributes->get('id');

        // On ne trace que la lecture d'un item précis d'une ressource sensible.
        if ($id === null || !in_array($resourceClass, self::SENSITIVE, true)) {
            return;
        }

        $parts = explode('\\', (string) $resourceClass);

        $log = (new AuditLog())
            ->setAction(AuditLog::ACTION_READ)
            ->setEntityClass(end($parts))
            ->setEntityId(is_numeric($id) ? (int) $id : null)
            ->setUsername($this->currentUsername())
            ->setIpAddress($request->getClientIp());

        $this->em->persist($log);
        $this->em->flush();
    }

    private function currentUsername(): ?string
    {
        $user = $this->security->getUser();
        if ($user instanceof User) {
            return $user->getLogin();
        }
        return $user?->getUserIdentifier();
    }
}
