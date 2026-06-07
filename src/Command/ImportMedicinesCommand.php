<?php

namespace App\Command;

use App\Entity\Medicine;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Contracts\HttpClient\HttpClientInterface;

#[AsCommand(
    name: 'app:import-medicines',
    description: 'Importe les médicaments depuis la Base de Données Publique des Médicaments (BDPM) gouvernementale',
)]
class ImportMedicinesCommand extends Command
{
    private const CIS_URL = 'https://base-donnees-publique.medicaments.gouv.fr/telechargement.php?fichier=CIS_bdpm.txt';
    private const COMPO_URL = 'https://base-donnees-publique.medicaments.gouv.fr/telechargement.php?fichier=CIS_COMPO_bdpm.txt';

    public function __construct(
        private EntityManagerInterface $em,
        private HttpClientInterface $httpClient,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('limit', 'l', InputOption::VALUE_OPTIONAL, 'Nombre maximum de médicaments à importer (0 = tous)', 0)
            ->addOption('status', 's', InputOption::VALUE_OPTIONAL, 'Filtrer par état (ex: Commercialisé)', 'Commercialisé')
            ->addOption('flush-every', null, InputOption::VALUE_OPTIONAL, 'Flush tous les N enregistrements', 500);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $limit = (int) $input->getOption('limit');
        $statusFilter = $input->getOption('status');
        $flushEvery = (int) $input->getOption('flush-every');

        $io->title('Import BDPM — Base de Données Publique des Médicaments');
        $io->note('Source : ' . self::CIS_URL);

        // --- Téléchargement du fichier compositions (pour les DCI) ---
        $io->section('1/3 — Téléchargement des compositions (DCI)');
        try {
            $compoContent = $this->httpClient->request('GET', self::COMPO_URL)->getContent();
        } catch (\Throwable $e) {
            $io->warning('Impossible de télécharger les compositions : ' . $e->getMessage());
            $compoContent = '';
        }

        // CIS → substances actives (DCI)
        $cisToSubstances = [];
        foreach (explode("\n", $compoContent) as $line) {
            $fields = explode("\t", trim($line));
            if (count($fields) < 7) continue;
            $cis = $fields[0];
            $substance = trim($fields[3] ?? '');
            $nature = trim($fields[6] ?? '');
            if ($nature === 'SA' && $substance) {
                $cisToSubstances[$cis][] = $substance;
            }
        }
        $io->success(sprintf('%d entrées de composition chargées', count($cisToSubstances)));

        // --- Téléchargement du fichier CIS ---
        $io->section('2/3 — Téléchargement de la liste des médicaments (CIS)');
        try {
            $cisContent = $this->httpClient->request('GET', self::CIS_URL)->getContent();
        } catch (\Throwable $e) {
            $io->error('Impossible de télécharger CIS_bdpm.txt : ' . $e->getMessage());
            return Command::FAILURE;
        }

        $lines = array_filter(explode("\n", $cisContent));
        $io->info(sprintf('%d lignes à traiter', count($lines)));

        // --- Import ---
        $io->section('3/3 — Import en base de données');
        $medRepo = $this->em->getRepository(Medicine::class);

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $io->progressStart(min(count($lines), $limit > 0 ? $limit : PHP_INT_MAX));

        foreach ($lines as $line) {
            $fields = explode("\t", trim($line));
            if (count($fields) < 7) { $skipped++; continue; }

            [$cis, $denomination, $forme, $voies, , , $etatComm] = array_pad($fields, 7, '');
            $cis = trim($cis);
            $etatComm = trim($etatComm);

            if ($statusFilter && stripos($etatComm, $statusFilter) === false) {
                $skipped++;
                continue;
            }

            $dci = isset($cisToSubstances[$cis])
                ? implode(' / ', array_unique($cisToSubstances[$cis]))
                : null;

            $medicine = $medRepo->findOneBy(['cisCode' => $cis]);
            if (!$medicine) {
                $medicine = new Medicine();
                $medicine->setCisCode($cis);
                $created++;
            } else {
                $updated++;
            }

            $medicine->setName(trim($denomination));
            $medicine->setDci($dci);
            $medicine->setPharmaceuticalForm(trim($forme) ?: null);
            $medicine->setRouteOfAdministration(trim($voies) ?: null);
            $medicine->setMarketingStatus($etatComm ?: null);

            $this->em->persist($medicine);

            $total = $created + $updated;
            if ($total % $flushEvery === 0) {
                $this->em->flush();
                $this->em->clear();
            }

            $io->progressAdvance();

            if ($limit > 0 && $total >= $limit) {
                break;
            }
        }

        $this->em->flush();
        $io->progressFinish();

        $io->success(sprintf(
            '%d médicaments créés, %d mis à jour, %d ignorés.',
            $created, $updated, $skipped
        ));

        return Command::SUCCESS;
    }
}
