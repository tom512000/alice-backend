<?php

namespace App\Controller;

use App\Entity\Bed;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Monitoring « temps réel » des constantes vitales des lits occupés.
 *
 * Faute de vrais moniteurs branchés, les valeurs sont SYNTHÉTIQUES : générées à
 * la volée par des oscillations sinusoïdales déterministes (seed = id du lit,
 * phase = horloge serveur) — aucun stockage. Elles dérivent doucement dans le
 * temps ; quelques lits « instables » franchissent périodiquement les seuils
 * d'alerte pour démontrer le bandeau critique côté front. Lecture seule, tous
 * rôles authentifiés (sécurité /api par défaut).
 */
#[Route('/api/monitoring')]
class MonitoringController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $em) {}

    /**
     * Instantané ponctuel (utilisé pour l'amorçage côté front) — préférer le
     * flux SSE /monitoring/stream pour le suivi continu.
     */
    #[Route('/vitals', methods: ['GET'])]
    public function vitals(): JsonResponse
    {
        return new JsonResponse($this->collectVitals(microtime(true)));
    }

    /**
     * Flux temps réel (Server-Sent Events) : pousse un état des constantes toutes
     * les 3 s tant que la connexion est ouverte. Le client se reconnecte à la fin
     * (on borne la durée pour ne pas monopoliser un worker PHP-FPM indéfiniment).
     */
    #[Route('/stream', methods: ['GET'])]
    public function streamVitals(): StreamedResponse
    {
        $response = new StreamedResponse(function (): void {
            @set_time_limit(0);
            while (ob_get_level() > 0) {
                ob_end_flush();
            }

            $start = time();
            do {
                // Recharge l'état des lits (admissions/sorties survenues entre-temps).
                $this->em->clear();
                $payload = $this->collectVitals(microtime(true));

                echo 'event: vitals' . "\n";
                echo 'data: ' . json_encode($payload) . "\n\n";
                @ob_flush();
                @flush();

                if (connection_aborted()) {
                    break;
                }
                sleep(3);
            } while (time() - $start < 300);
        });

        $response->headers->set('Content-Type', 'text/event-stream');
        $response->headers->set('Cache-Control', 'no-cache');
        $response->headers->set('Connection', 'keep-alive');
        // Empêche Nginx (proxy/fastcgi) de bufferiser la réponse : indispensable au SSE.
        $response->headers->set('X-Accel-Buffering', 'no');

        return $response;
    }

    /**
     * Historique « à la volée » (option A) : les constantes étant une fonction
     * déterministe de (lit, temps), on RECONSTRUIT la courbe des dernières minutes
     * en échantillonnant la fonction — aucun stockage. Le dernier point coïncide
     * avec la valeur live du flux.
     */
    #[Route('/history', methods: ['GET'])]
    public function history(Request $request): JsonResponse
    {
        $bedId = (int) $request->query->get('bedId', 0);
        if ($bedId <= 0) {
            return new JsonResponse(['error' => 'Paramètre bedId requis.'], 400);
        }
        $minutes = max(1, min(180, (int) $request->query->get('minutes', 30)));
        $points = max(10, min(240, (int) $request->query->get('points', 90)));

        $now = microtime(true);
        $window = $minutes * 60;
        $step = $window / ($points - 1);

        $series = [];
        for ($i = 0; $i < $points; $i++) {
            $t = $now - $window + $i * $step;
            $series[] = ['ts' => (int) round($t * 1000)] + $this->rawVitals($bedId, $t);
        }

        return new JsonResponse(['bedId' => $bedId, 'minutes' => $minutes, 'points' => $series]);
    }

    /** @return list<array<string,mixed>> constantes des lits actuellement occupés */
    private function collectVitals(float $t): array
    {
        $out = [];
        foreach ($this->em->getRepository(Bed::class)->findAll() as $bed) {
            if ($bed->getStatus() !== 'occupied') {
                continue; // pas de patient => pas de moniteur branché
            }

            $patient = $bed->getCurrentStay()?->getPatient();
            $metrics = $this->generateMetrics((int) $bed->getId(), $t);

            $out[] = [
                'bedId' => $bed->getId(),
                'bedLabel' => $bed->getLabel(),
                'roomName' => $bed->getRoom()?->getName(),
                'patient' => $patient ? [
                    'id' => $patient->getId(),
                    'firstname' => $patient->getFirstname(),
                    'lastname' => $patient->getLastname(),
                ] : null,
                'severity' => $this->worst(array_map(static fn (array $m) => $m['severity'], $metrics)),
                'metrics' => $metrics,
            ];
        }

        return $out;
    }

    /**
     * Valeurs numériques brutes des constantes pour un lit à l'instant $t.
     * Déterministe (seed = lit, phase = temps) : c'est la source unique de la
     * forme d'onde, partagée par le live, le flux et l'historique.
     *
     * @return array{heartRate:int,spo2:int,systolic:int,diastolic:int,respiratoryRate:int,temperature:float}
     */
    private function rawVitals(int $bedId, float $t): array
    {
        $phase = $bedId * 1.7;
        $unstable = $bedId % 5; // désigne le type d'instabilité éventuel de ce lit

        // Fréquence cardiaque (bpm)
        $hrCenter = 80.0; $hrAmp = 12.0;
        if ($unstable === 0) { $hrCenter = 104.0; $hrAmp = 40.0; }          // épisodes de tachycardie
        $heartRate = (int) round($hrCenter + $hrAmp * sin($t / 21 + $phase));

        // SpO2 (%)
        $spo2Center = 97.0; $spo2Amp = 2.0;
        if ($unstable === 2) { $spo2Center = 93.0; $spo2Amp = 6.0; }        // épisodes de désaturation
        $spo2 = (int) round(min(100.0, $spo2Center + $spo2Amp * sin($t / 18 + $phase)));

        // Tension artérielle (mmHg)
        $sys = 122.0 + 16.0 * sin($t / 37 + $phase);
        $dia = 78.0 + 8.0 * sin($t / 37 + $phase + 1);
        if ($unstable === 3) { $sys = 150.0 + 40.0 * sin($t / 27 + $phase); } // poussées hypertensives

        // Fréquence respiratoire (/min)
        $respiratoryRate = (int) round(16 + 3 * sin($t / 29 + $phase));

        // Température (°C)
        $tempCenter = 36.9; $tempAmp = 0.5;
        if ($unstable === 1) { $tempCenter = 38.1; $tempAmp = 1.4; }        // pics fébriles
        $temperature = round($tempCenter + $tempAmp * sin($t / 47 + $phase), 1);

        return [
            'heartRate' => $heartRate,
            'spo2' => $spo2,
            'systolic' => (int) round($sys),
            'diastolic' => (int) round($dia),
            'respiratoryRate' => $respiratoryRate,
            'temperature' => $temperature,
        ];
    }

    /** @return list<array{key:string,label:string,unit:string,value:int|float|string,severity:string}> */
    private function generateMetrics(int $bedId, float $t): array
    {
        $v = $this->rawVitals($bedId, $t);
        $heartRate = $v['heartRate'];
        $spo2 = $v['spo2'];
        $sys = $v['systolic'];
        $dia = $v['diastolic'];
        $respiratoryRate = $v['respiratoryRate'];
        $temperature = $v['temperature'];

        return [
            ['key' => 'heartRate',       'label' => 'FC',   'unit' => 'bpm',  'value' => $heartRate,       'severity' => $this->classify($heartRate, 50, 110, 40, 130)],
            ['key' => 'spo2',            'label' => 'SpO₂', 'unit' => '%',    'value' => $spo2,            'severity' => $this->classifyLow($spo2, 94, 90)],
            ['key' => 'bloodPressure',   'label' => 'TA',   'unit' => 'mmHg', 'value' => $sys . '/' . $dia, 'severity' => $this->classify($sys, 100, 160, 90, 180)],
            ['key' => 'respiratoryRate', 'label' => 'FR',   'unit' => '/min', 'value' => $respiratoryRate, 'severity' => $this->classify($respiratoryRate, 10, 24, 8, 28)],
            ['key' => 'temperature',     'label' => 'T°',   'unit' => '°C',   'value' => $temperature,     'severity' => $this->classify($temperature, 35.8, 38.3, 35.0, 39.5)],
        ];
    }

    /** Sévérité d'une valeur avec bornes d'alerte (warn) basse/haute puis critiques basse/haute. */
    private function classify(float $v, float $warnLow, float $warnHigh, float $critLow, float $critHigh): string
    {
        if ($v <= $critLow || $v >= $critHigh) {
            return 'critical';
        }
        if ($v < $warnLow || $v > $warnHigh) {
            return 'warning';
        }
        return 'normal';
    }

    /** Sévérité d'une valeur où seul « trop bas » compte (ex. SpO2). */
    private function classifyLow(float $v, float $warn, float $crit): string
    {
        if ($v < $crit) {
            return 'critical';
        }
        if ($v < $warn) {
            return 'warning';
        }
        return 'normal';
    }

    /** @param list<string> $severities */
    private function worst(array $severities): string
    {
        if (in_array('critical', $severities, true)) {
            return 'critical';
        }
        if (in_array('warning', $severities, true)) {
            return 'warning';
        }
        return 'normal';
    }
}
