<?php

namespace App\Command;

use App\Message\AppointmentReminderMessage;
use App\Repository\AppointmentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsCommand(
    name: 'app:send-appointment-reminders',
    description: 'Envoie un rappel par email pour les rendez-vous programmés dans les 24h',
)]
class SendAppointmentRemindersCommand extends Command
{
    private const REMINDER_WINDOW_HOURS = 24;

    public function __construct(
        private AppointmentRepository $appointments,
        private EntityManagerInterface $em,
        private MessageBusInterface $bus,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Envoi des rappels de rendez-vous');

        $now = new \DateTimeImmutable();
        $windowEnd = $now->modify(sprintf('+%d hours', self::REMINDER_WINDOW_HOURS));

        $appointments = $this->appointments->createQueryBuilder('a')
            ->andWhere('a.status = :status')
            ->setParameter('status', 'scheduled')
            ->andWhere('a.scheduledAt BETWEEN :now AND :end')
            ->setParameter('now', $now)
            ->setParameter('end', $windowEnd)
            ->andWhere('a.reminderSentAt IS NULL')
            ->getQuery()
            ->getResult();

        $sent = 0;
        foreach ($appointments as $appointment) {
            // Marque + flush AVANT le dispatch : garantit qu'un re-run de la commande
            // (ou un crash en cours de boucle) ne renverra jamais deux fois le même
            // rappel, même si le handler async n'a pas encore traité le message.
            $appointment->setReminderSentAt(new \DateTimeImmutable());
            $this->em->flush();

            try {
                $this->bus->dispatch(new AppointmentReminderMessage($appointment->getId()));
                $sent++;
            } catch (\Throwable $e) {
                $io->error(sprintf('Échec dispatch pour le RDV #%d : %s', $appointment->getId(), $e->getMessage()));
            }
        }

        $io->success(sprintf('%d rappel(s) envoyé(s).', $sent));

        return Command::SUCCESS;
    }
}
