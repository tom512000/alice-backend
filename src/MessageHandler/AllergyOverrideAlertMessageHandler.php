<?php

namespace App\MessageHandler;

use App\Message\AllergyOverrideAlertMessage;
use App\Repository\PrescriptionRepository;
use App\Repository\UserRepository;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Mime\Email;
use Twig\Environment;

#[AsMessageHandler]
final class AllergyOverrideAlertMessageHandler
{
    public function __construct(
        private readonly PrescriptionRepository $prescriptions,
        private readonly UserRepository $users,
        private readonly MailerInterface $mailer,
        private readonly Environment $twig,
        private readonly LoggerInterface $logger,
    ) {}

    public function __invoke(AllergyOverrideAlertMessage $message): void
    {
        $prescription = $this->prescriptions->find($message->getPrescriptionId());
        if ($prescription === null) {
            return;
        }

        $prescriber = $message->getPrescriberId() !== null
            ? $this->users->find($message->getPrescriberId())
            : null;

        // L'alerte va à "quelqu'un d'autre que le prescripteur" : on l'exclut
        // même s'il est lui-même ROLE_ADMIN.
        $recipients = array_values(array_filter(
            $this->users->findAdminEmails(),
            static fn (string $email) => $email !== $prescriber?->getEmail(),
        ));

        if ($recipients === []) {
            return;
        }

        $patient = $prescription->getConsultation()?->getPatient();
        $prescriberName = $prescriber !== null
            ? trim($prescriber->getFirstname() . ' ' . $prescriber->getLastname())
            : 'Prescripteur inconnu';

        $email = (new Email())
            ->from('no-reply@alice-hospital.local')
            ->to(...$recipients)
            ->subject('Alerte : blocage allergie outrepassé')
            ->html($this->twig->render('emails/allergy_override_alert.html.twig', [
                'prescription' => $prescription,
                'patient' => $patient,
                'prescriberName' => $prescriberName,
                'conflicts' => $message->getConflicts(),
            ]));

        try {
            $this->mailer->send($email);
        } catch (TransportExceptionInterface $e) {
            $this->logger->error('Échec envoi alerte allergie override', [
                'exception' => $e,
                'prescriptionId' => $message->getPrescriptionId(),
            ]);
        }
    }
}
