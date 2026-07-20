<?php

namespace App\Controller;

use App\Entity\Appointment;
use App\Entity\AuditLog;
use App\Entity\Bed;
use App\Entity\Consent;
use App\Entity\Diagnosis;
use App\Entity\Patient;
use App\Entity\Stay;
use App\Entity\SurgicalOperation;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Agrège en un seul aller-retour les indicateurs et séries du tableau de bord,
 * pour éviter au frontend de reconstituer des statistiques à partir de N appels
 * paginés sur les collections API Platform. Lecture seule, aucune ressource.
 */
#[Route('/api/dashboard')]
class DashboardStatsController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $em) {}

    #[Route('/stats', methods: ['GET'])]
    public function stats(): JsonResponse
    {
        $today = new \DateTime('today');
        $beds = $this->bedOccupancy();
        $bedCounts = ['free' => 0, 'reserved' => 0, 'occupied' => 0];
        foreach ($beds as $row) {
            $bedCounts[$row['label']] = $row['count'];
        }

        return new JsonResponse([
            'kpis' => [
                'patientsTotal' => $this->count(Patient::class),
                'patientsHospitalizedNow' => $this->patientsHospitalizedNow($today),
                'appointmentsToday' => $this->appointmentsToday($today),
                'bedsTotal' => array_sum($bedCounts),
                'bedsFree' => $bedCounts['free'],
                'bedsReserved' => $bedCounts['reserved'],
                'bedsOccupied' => $bedCounts['occupied'],
                'upcomingOperations' => $this->upcomingOperations($today),
            ],
            'bedOccupancy' => $beds,
            'appointmentsNext14Days' => $this->appointmentsNext14Days($today),
            'stayMovementsLast14Days' => $this->stayMovements($today),
            'diagnosesByType' => $this->groupCount(Diagnosis::class, 'type'),
            'topIcd10' => $this->topIcd10(),
            'patientsByGender' => $this->groupCount(Patient::class, 'gender'),
            'surgicalOperationsByStatus' => $this->groupCount(SurgicalOperation::class, 'status'),
            'consentsByStatus' => $this->groupCount(Consent::class, 'status'),
            'auditActionsLast7Days' => $this->isGranted('ROLE_ADMIN') ? $this->auditActionsLast7Days($today) : null,
        ]);
    }

    private function count(string $entityClass): int
    {
        return (int) $this->em->createQueryBuilder()
            ->select('COUNT(e.id)')
            ->from($entityClass, 'e')
            ->getQuery()->getSingleScalarResult();
    }

    /** @return list<array{label: string, count: int}> */
    private function groupCount(string $entityClass, string $field): array
    {
        $rows = $this->em->createQueryBuilder()
            ->select("e.$field AS label", 'COUNT(e.id) AS count')
            ->from($entityClass, 'e')
            ->groupBy("e.$field")
            ->orderBy('count', 'DESC')
            ->getQuery()->getResult();

        return array_map(
            static fn (array $r) => ['label' => (string) ($r['label'] ?? 'inconnu'), 'count' => (int) $r['count']],
            $rows
        );
    }

    private function patientsHospitalizedNow(\DateTime $today): int
    {
        return (int) $this->em->createQueryBuilder()
            ->select('COUNT(s.id)')
            ->from(Stay::class, 's')
            ->where('s.startDate <= :today')
            ->andWhere('s.endDate IS NULL OR s.endDate > :today')
            ->setParameter('today', $today)
            ->getQuery()->getSingleScalarResult();
    }

    private function appointmentsToday(\DateTime $today): int
    {
        $tomorrow = (clone $today)->modify('+1 day');

        return (int) $this->em->createQueryBuilder()
            ->select('COUNT(a.id)')
            ->from(Appointment::class, 'a')
            ->where('a.scheduledAt >= :today AND a.scheduledAt < :tomorrow')
            ->setParameter('today', $today)
            ->setParameter('tomorrow', $tomorrow)
            ->getQuery()->getSingleScalarResult();
    }

    private function upcomingOperations(\DateTime $today): int
    {
        return (int) $this->em->createQueryBuilder()
            ->select('COUNT(o.id)')
            ->from(SurgicalOperation::class, 'o')
            ->where('o.status = :status')
            ->andWhere('o.scheduledAt >= :today')
            ->setParameter('status', 'scheduled')
            ->setParameter('today', $today)
            ->getQuery()->getSingleScalarResult();
    }

    /** @return list<array{label: string, count: int}> statut dérivé (Bed::getStatus()), pas de champ stocké */
    private function bedOccupancy(): array
    {
        $beds = $this->em->createQueryBuilder()
            ->select('b', 's')
            ->from(Bed::class, 'b')
            ->leftJoin('b.stays', 's')
            ->getQuery()->getResult();

        $counts = ['free' => 0, 'reserved' => 0, 'occupied' => 0];
        foreach ($beds as $bed) {
            $counts[$bed->getStatus()]++;
        }

        return array_map(
            static fn (string $label, int $count) => ['label' => $label, 'count' => $count],
            array_keys($counts),
            array_values($counts)
        );
    }

    /** @return list<array{date: string, count: int}> */
    private function appointmentsNext14Days(\DateTime $today): array
    {
        $end = (clone $today)->modify('+14 days');
        $rows = $this->em->createQueryBuilder()
            ->select('a.scheduledAt AS scheduledAt')
            ->from(Appointment::class, 'a')
            ->where('a.scheduledAt >= :today AND a.scheduledAt < :end')
            ->setParameter('today', $today)
            ->setParameter('end', $end)
            ->getQuery()->getResult();

        $counts = [];
        for ($i = 0; $i < 14; $i++) {
            $counts[(clone $today)->modify("+{$i} days")->format('Y-m-d')] = 0;
        }
        foreach ($rows as $row) {
            $day = $row['scheduledAt']->format('Y-m-d');
            if (isset($counts[$day])) {
                $counts[$day]++;
            }
        }

        return array_map(
            static fn (string $date, int $count) => ['date' => $date, 'count' => $count],
            array_keys($counts),
            array_values($counts)
        );
    }

    /** @return list<array{date: string, admissions: int, discharges: int}> */
    private function stayMovements(\DateTime $today): array
    {
        $start = (clone $today)->modify('-13 days');
        $end = (clone $today)->modify('+1 day');

        $counts = [];
        for ($i = -13; $i <= 0; $i++) {
            $counts[(clone $today)->modify("{$i} days")->format('Y-m-d')] = ['admissions' => 0, 'discharges' => 0];
        }

        $admissions = $this->em->createQueryBuilder()
            ->select('s.startDate AS d')
            ->from(Stay::class, 's')
            ->where('s.startDate >= :start AND s.startDate < :end')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->getQuery()->getResult();
        foreach ($admissions as $row) {
            $day = $row['d']->format('Y-m-d');
            if (isset($counts[$day])) {
                $counts[$day]['admissions']++;
            }
        }

        $discharges = $this->em->createQueryBuilder()
            ->select('s.endDate AS d')
            ->from(Stay::class, 's')
            ->where('s.endDate IS NOT NULL AND s.endDate >= :start AND s.endDate < :end')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->getQuery()->getResult();
        foreach ($discharges as $row) {
            $day = $row['d']->format('Y-m-d');
            if (isset($counts[$day])) {
                $counts[$day]['discharges']++;
            }
        }

        return array_map(
            static fn (string $date, array $c) => ['date' => $date, 'admissions' => $c['admissions'], 'discharges' => $c['discharges']],
            array_keys($counts),
            array_values($counts)
        );
    }

    /** @return list<array{code: string, label: string, count: int}> */
    private function topIcd10(): array
    {
        $rows = $this->em->createQueryBuilder()
            ->select('d.icd10Code AS code', 'd.label AS label', 'COUNT(d.id) AS count')
            ->from(Diagnosis::class, 'd')
            ->where('d.icd10Code IS NOT NULL')
            ->groupBy('d.icd10Code, d.label')
            ->orderBy('count', 'DESC')
            ->setMaxResults(5)
            ->getQuery()->getResult();

        return array_map(
            static fn (array $r) => ['code' => (string) $r['code'], 'label' => (string) $r['label'], 'count' => (int) $r['count']],
            $rows
        );
    }

    /** @return list<array{label: string, count: int}> */
    private function auditActionsLast7Days(\DateTime $today): array
    {
        $since = (clone $today)->modify('-6 days');

        return $this->groupCountSince(AuditLog::class, 'action', 'createdAt', $since);
    }

    /** @return list<array{label: string, count: int}> */
    private function groupCountSince(string $entityClass, string $field, string $dateField, \DateTime $since): array
    {
        $rows = $this->em->createQueryBuilder()
            ->select("e.$field AS label", 'COUNT(e.id) AS count')
            ->from($entityClass, 'e')
            ->where("e.$dateField >= :since")
            ->setParameter('since', $since)
            ->groupBy("e.$field")
            ->orderBy('count', 'DESC')
            ->getQuery()->getResult();

        return array_map(
            static fn (array $r) => ['label' => (string) ($r['label'] ?? 'inconnu'), 'count' => (int) $r['count']],
            $rows
        );
    }
}
