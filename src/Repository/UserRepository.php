<?php

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;

/**
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository implements PasswordUpgraderInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    /**
     * Used to upgrade (rehash) the user's password automatically over time.
     */
    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', $user::class));
        }

        $user->setPassword($newHashedPassword);
        $this->getEntityManager()->persist($user);
        $this->getEntityManager()->flush();
    }

    /**
     * Emails de tous les ROLE_ADMIN ayant un email renseigné. `roles` est une colonne
     * JSON : on filtre en PHP via getRoles() plutôt qu'avec un LIKE DQL (non supporté
     * nativement sur json/jsonb par Postgres).
     *
     * @return list<string>
     */
    public function findAdminEmails(): array
    {
        $candidates = $this->createQueryBuilder('u')
            ->andWhere('u.email IS NOT NULL')
            ->getQuery()
            ->getResult();

        return array_values(array_filter(array_map(
            static fn (User $u) => in_array('ROLE_ADMIN', $u->getRoles(), true) ? $u->getEmail() : null,
            $candidates,
        )));
    }
}
