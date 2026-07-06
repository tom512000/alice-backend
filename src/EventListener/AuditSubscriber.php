<?php

namespace App\EventListener;

use App\Entity\AuditLog;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Events;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Trace toute création / modification / suppression d'entité métier dans AuditLog.
 *
 * Fonctionnement en deux temps pour respecter le cycle de vie Doctrine :
 *  - onFlush : on inspecte l'UnitOfWork et on met en file les entrées d'audit à créer ;
 *  - postFlush : on persiste ces entrées puis on flush à nouveau (l'AuditLog n'étant
 *    jamais lui-même audité, il n'y a pas de récursion).
 */
#[AsDoctrineListener(event: Events::onFlush)]
#[AsDoctrineListener(event: Events::postFlush)]
class AuditSubscriber
{
    /** Champs jamais journalisés (secrets / volumineux). */
    private const IGNORED_FIELDS = ['password', 'plainPassword', 'totpSecret', 'base64Content'];

    /** @var array<int, array{action:string, class:string, id:?int, changes:?array}> */
    private array $queued = [];

    public function __construct(
        private readonly Security $security,
        private readonly RequestStack $requestStack,
    ) {}

    public function onFlush(OnFlushEventArgs $args): void
    {
        $uow = $args->getObjectManager()->getUnitOfWork();

        foreach ($uow->getScheduledEntityInsertions() as $entity) {
            if (!$this->isAuditable($entity)) {
                continue;
            }
            $this->queued[] = [
                'action' => AuditLog::ACTION_CREATE,
                'class' => $this->shortName($entity),
                'id' => $this->extractId($entity),
                'changes' => $this->normalizeChangeSet($uow->getEntityChangeSet($entity)),
            ];
        }

        foreach ($uow->getScheduledEntityUpdates() as $entity) {
            if (!$this->isAuditable($entity)) {
                continue;
            }
            $changes = $this->normalizeChangeSet($uow->getEntityChangeSet($entity));
            if ($changes === []) {
                continue;
            }
            $this->queued[] = [
                'action' => AuditLog::ACTION_UPDATE,
                'class' => $this->shortName($entity),
                'id' => $this->extractId($entity),
                'changes' => $changes,
            ];
        }

        foreach ($uow->getScheduledEntityDeletions() as $entity) {
            if (!$this->isAuditable($entity)) {
                continue;
            }
            $this->queued[] = [
                'action' => AuditLog::ACTION_DELETE,
                'class' => $this->shortName($entity),
                'id' => $this->extractId($entity),
                'changes' => null,
            ];
        }
    }

    public function postFlush(PostFlushEventArgs $args): void
    {
        if ($this->queued === []) {
            return;
        }

        $queued = $this->queued;
        $this->queued = [];

        $em = $args->getObjectManager();
        $username = $this->currentUsername();
        $ip = $this->requestStack->getCurrentRequest()?->getClientIp();

        foreach ($queued as $item) {
            $log = (new AuditLog())
                ->setAction($item['action'])
                ->setEntityClass($item['class'])
                ->setEntityId($item['id'])
                ->setChanges($item['changes'])
                ->setUsername($username)
                ->setIpAddress($ip);
            $em->persist($log);
        }

        $em->flush();
    }

    private function isAuditable(object $entity): bool
    {
        // On n'audite jamais le journal lui-même (récursion) ni des objets hors domaine.
        return $entity instanceof \App\Entity\AuditLog === false
            && str_starts_with($entity::class, 'App\\Entity\\');
    }

    private function shortName(object $entity): string
    {
        $parts = explode('\\', $entity::class);
        return end($parts);
    }

    private function extractId(object $entity): ?int
    {
        if (method_exists($entity, 'getId')) {
            $id = $entity->getId();
            return is_int($id) ? $id : (is_numeric($id) ? (int) $id : null);
        }
        return null;
    }

    /**
     * @param array<string, array{0: mixed, 1: mixed}> $changeSet
     * @return array<string, array{0: mixed, 1: mixed}>
     */
    private function normalizeChangeSet(array $changeSet): array
    {
        $out = [];
        foreach ($changeSet as $field => $values) {
            if (in_array($field, self::IGNORED_FIELDS, true)) {
                continue;
            }
            $out[$field] = [$this->scalarize($values[0] ?? null), $this->scalarize($values[1] ?? null)];
        }
        return $out;
    }

    private function scalarize(mixed $value): mixed
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format(\DATE_ATOM);
        }
        if (is_object($value)) {
            if (method_exists($value, 'getId')) {
                return $this->shortName($value) . '#' . $value->getId();
            }
            return method_exists($value, '__toString') ? (string) $value : $value::class;
        }
        return $value;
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
