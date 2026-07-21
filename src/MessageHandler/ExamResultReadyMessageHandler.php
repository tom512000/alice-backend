<?php

namespace App\MessageHandler;

use App\Message\ExamResultReadyMessage;
use App\Repository\MedicalExamRepository;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Mime\Email;
use Twig\Environment;

#[AsMessageHandler]
final class ExamResultReadyMessageHandler
{
    public function __construct(
        private readonly MedicalExamRepository $medicalExams,
        private readonly MailerInterface $mailer,
        private readonly Environment $twig,
        private readonly LoggerInterface $logger,
    ) {}

    public function __invoke(ExamResultReadyMessage $message): void
    {
        $exam = $this->medicalExams->find($message->getMedicalExamId());
        $prescriberEmail = $exam?->getPrescribedBy()?->getEmail();
        if ($exam === null || $prescriberEmail === null) {
            return;
        }

        $email = (new Email())
            ->from('no-reply@alice-hospital.local')
            ->to($prescriberEmail)
            ->subject('Résultat d\'examen disponible')
            ->html($this->twig->render('emails/exam_result_ready.html.twig', [
                'exam' => $exam,
            ]));

        try {
            $this->mailer->send($email);
        } catch (TransportExceptionInterface $e) {
            $this->logger->error('Échec envoi notification résultat examen', [
                'exception' => $e,
                'medicalExamId' => $message->getMedicalExamId(),
            ]);
        }
    }
}
