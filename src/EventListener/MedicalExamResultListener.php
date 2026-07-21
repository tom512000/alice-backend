<?php

namespace App\EventListener;

use App\Entity\MedicalExam;
use App\Message\ExamResultReadyMessage;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Events;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Détecte la transition `resultDate` null → non-null sur MedicalExam et notifie
 * le prescripteur par email que le résultat est disponible.
 *
 * Même structure en deux temps qu'AuditSubscriber : on ne peut pas déclencher
 * d'effet de bord pendant onFlush (UnitOfWork encore en cours de calcul), donc on
 * met en file dans onFlush et on dispatche dans postFlush. Important : on vide
 * la file AVANT de dispatcher, car AuditSubscriber::postFlush refait un
 * $em->flush() qui re-déclenche onFlush/postFlush de CE listener aussi — sans ce
 * clear préalable, on risquerait un double envoi.
 */
#[AsDoctrineListener(event: Events::onFlush)]
#[AsDoctrineListener(event: Events::postFlush)]
class MedicalExamResultListener
{
    /** @var list<int> */
    private array $queued = [];

    public function __construct(
        private readonly MessageBusInterface $bus,
        private readonly LoggerInterface $logger,
    ) {}

    public function onFlush(OnFlushEventArgs $args): void
    {
        $uow = $args->getObjectManager()->getUnitOfWork();

        foreach ($uow->getScheduledEntityUpdates() as $entity) {
            if (!$entity instanceof MedicalExam) {
                continue;
            }

            $changeSet = $uow->getEntityChangeSet($entity);
            if (!isset($changeSet['resultDate'])) {
                continue;
            }

            [$old, $new] = $changeSet['resultDate'];
            if ($old === null && $new !== null && $entity->getId() !== null) {
                $this->queued[] = $entity->getId();
            }
        }
    }

    public function postFlush(PostFlushEventArgs $args): void
    {
        if ($this->queued === []) {
            return;
        }

        $examIds = $this->queued;
        $this->queued = [];

        foreach ($examIds as $examId) {
            try {
                $this->bus->dispatch(new ExamResultReadyMessage($examId));
            } catch (\Throwable $e) {
                $this->logger->error('Échec dispatch notification résultat examen', [
                    'exception' => $e,
                    'examId' => $examId,
                ]);
            }
        }
    }
}
