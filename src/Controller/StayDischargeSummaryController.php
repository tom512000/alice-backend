<?php

namespace App\Controller;

use App\Entity\Diagnosis;
use App\Entity\Stay;
use App\Entity\SurgicalOperation;
use App\Service\GeminiClient;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Génère un brouillon de compte-rendu de sortie à partir des données structurées
 * du séjour (diagnostics, interventions, observations infirmières). Rien n'est
 * persisté ni pré-rempli automatiquement : le médecin relit et copie le texte
 * s'il le juge correct — l'IA rédige, elle ne décide jamais du contenu médical.
 */
class StayDischargeSummaryController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly GeminiClient $gemini,
    ) {}

    public function __invoke(Stay $data): JsonResponse
    {
        $patient = $data->getPatient();
        if ($patient === null) {
            return new JsonResponse(['message' => 'Séjour sans patient associé.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $diagnoses = $this->em->createQueryBuilder()
            ->select('d')
            ->from(Diagnosis::class, 'd')
            ->where('d.stay = :stay')
            ->setParameter('stay', $data)
            ->getQuery()->getResult();

        $operations = $this->em->createQueryBuilder()
            ->select('o')
            ->from(SurgicalOperation::class, 'o')
            ->where('o.stay = :stay')
            ->setParameter('stay', $data)
            ->getQuery()->getResult();

        $prompt = $this->buildPrompt($data, $diagnoses, $operations);

        try {
            $summary = $this->gemini->generate(
                prompt: $prompt,
                systemInstruction: 'Tu rédiges des brouillons de comptes-rendus de sortie hospitaliers en français, '
                    . 'style médical sobre et factuel. Ne mentionne que les informations fournies ; '
                    . "n'invente aucun résultat d'examen, dosage ou fait médical absent des données transmises. "
                    . 'Structure en paragraphes courts : motif d\'hospitalisation, déroulement, sortie. '
                    . 'Réponds en texte brut uniquement, sans aucune syntaxe markdown (pas de **gras**, pas de titres avec #, pas de listes à puces).',
            );
        } catch (\Throwable) {
            return new JsonResponse(['message' => "Génération IA indisponible pour le moment."], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        return new JsonResponse(['summary' => $summary]);
    }

    /**
     * @param iterable<Diagnosis> $diagnoses
     * @param iterable<SurgicalOperation> $operations
     */
    private function buildPrompt(Stay $stay, iterable $diagnoses, iterable $operations): string
    {
        $patient = $stay->getPatient();
        $lines = [];

        $lines[] = sprintf(
            'Patient : %s %s, né(e) le %s.',
            $patient?->getFirstname(),
            $patient?->getLastname(),
            $patient?->getBirthdate()?->format('d/m/Y') ?? 'date inconnue'
        );
        $lines[] = sprintf(
            'Séjour du %s au %s, service %s.',
            $stay->getStartDate()?->format('d/m/Y'),
            $stay->getEndDate()?->format('d/m/Y') ?? '(en cours)',
            $stay->getService()?->getServiceName() ?? 'non renseigné'
        );

        $diagnosesLines = [];
        foreach ($diagnoses as $d) {
            $diagnosesLines[] = sprintf('- %s (%s, %s)%s', $d->getLabel(), $d->getType(), $d->getCertainty(), $d->getIcd10Code() ? ' [' . $d->getIcd10Code() . ']' : '');
        }
        if ($diagnosesLines !== []) {
            $lines[] = "\nDiagnostics posés durant le séjour :\n" . implode("\n", $diagnosesLines);
        }

        $opsLines = [];
        foreach ($operations as $op) {
            $opsLines[] = sprintf('- %s (%s)%s', $op->getOperationType(), $op->getStatus(), $op->getComplications() ? ' — complications : ' . $op->getComplications() : '');
        }
        if ($opsLines !== []) {
            $lines[] = "\nInterventions chirurgicales :\n" . implode("\n", $opsLines);
        }

        $obsLines = [];
        foreach ($stay->getObservations() as $obs) {
            $obsLines[] = sprintf('- [%s] %s', $obs->getObservationDate()?->format('d/m/Y H:i'), $obs->getNote());
        }
        if ($obsLines !== []) {
            $lines[] = "\nObservations infirmières durant le séjour :\n" . implode("\n", $obsLines);
        }

        if ($stay->getObservation()) {
            $lines[] = "\nObservation générale du séjour :\n" . $stay->getObservation();
        }

        $lines[] = "\nRédige un brouillon de compte-rendu de sortie basé uniquement sur ces éléments.";

        return implode("\n", $lines);
    }
}
