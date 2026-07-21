<?php

namespace App\MessageHandler;

use App\Message\AppointmentReminderMessage;
use App\Repository\AppointmentRepository;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Mime\Email;
use Twig\Environment;

#[AsMessageHandler]
final class AppointmentReminderMessageHandler
{
    public function __construct(
        private readonly AppointmentRepository $appointments,
        private readonly MailerInterface $mailer,
        private readonly Environment $twig,
        private readonly LoggerInterface $logger,
    ) {}

    public function __invoke(AppointmentReminderMessage $message): void
    {
        $appointment = $this->appointments->find($message->getAppointmentId());
        $patientEmail = $appointment?->getPatient()?->getEmail();
        if ($appointment === null || $patientEmail === null) {
            return;
        }

        $email = (new Email())
            ->from('no-reply@alice-hospital.local')
            ->to($patientEmail)
            ->subject('Rappel de rendez-vous')
            ->html($this->twig->render('emails/appointment_reminder.html.twig', [
                'appointment' => $appointment,
            ]));

        try {
            $this->mailer->send($email);
        } catch (TransportExceptionInterface $e) {
            $this->logger->error('Échec envoi rappel de RDV', [
                'exception' => $e,
                'appointmentId' => $message->getAppointmentId(),
            ]);
        }
    }
}
