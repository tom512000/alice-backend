<?php

namespace App\Controller;

use App\Entity\Prescription;
use App\Service\AllergyCrossChecker;
use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

/**
 * Génère le PDF de l'ordonnance à partir des données structurées de la prescription
 * (patient, prescripteur, traitements) — aucun document n'est stocké, le PDF est
 * recalculé à chaque téléchargement. Ré-exécute AllergyCrossChecker au moment de la
 * génération pour signaler un conflit encore actif (ex. allergie ajoutée depuis).
 */
class PrescriptionPdfController extends AbstractController
{
    public function __construct(private readonly AllergyCrossChecker $allergyCrossChecker) {}

    public function __invoke(Prescription $data): Response
    {
        $patient = $data->getConsultation()?->getPatient();
        $doctor = $data->getUser();

        $allergyConflicts = $patient ? $this->allergyCrossChecker->check($patient, $data->getTreatments()) : [];

        $html = $this->renderView('pdf/prescription.html.twig', [
            'prescription' => $data,
            'patient' => $patient,
            'doctor' => $doctor,
            'consultationDate' => $data->getConsultation()?->getConsultationDate()?->format('d/m/Y') ?? '—',
            'allergyConflicts' => $allergyConflicts,
            'generatedAt' => (new \DateTime())->format('d/m/Y à H:i'),
        ]);

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4');
        $dompdf->render();

        $filename = 'ordonnance-' . ($data->getNumber() ?: $data->getId()) . '.pdf';

        return new Response($dompdf->output(), Response::HTTP_OK, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => sprintf('attachment; filename="%s"', $filename),
        ]);
    }
}
