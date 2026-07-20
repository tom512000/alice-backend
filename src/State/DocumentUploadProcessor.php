<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Document;
use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * Décode le contenu base64 envoyé sur un Document, l'écrit sur disque (hors dossier public),
 * renseigne les métadonnées (uploadedBy, uploadedAt, filePath) puis délègue la persistance.
 */
class DocumentUploadProcessor implements ProcessorInterface
{
    /** Taille maximale du fichier décodé (10 Mo). */
    private const MAX_SIZE_BYTES = 10 * 1024 * 1024;

    /** Types MIME autorisés (documents de santé courants). */
    private const ALLOWED_MIME_TYPES = [
        'application/pdf',
        'image/jpeg',
        'image/png',
        'image/tiff',
        'text/plain',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ];

    /** Extensions autorisées (cohérentes avec les MIME ci-dessus). */
    private const ALLOWED_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'tif', 'tiff', 'txt', 'doc', 'docx'];

    public function __construct(
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')]
        private ProcessorInterface $processor,
        private Security $security,
        private string $documentsDirectory,
    ) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        if ($data instanceof Document) {
            if ($data->getBase64Content() !== null && $data->getBase64Content() !== '') {
                $this->storeFile($data);
            }

            if ($data->getUploadedBy() === null) {
                $user = $this->security->getUser();
                if ($user instanceof User) {
                    $data->setUploadedBy($user);
                }
            }

            if ($data->getUploadedAt() === null) {
                $data->setUploadedAt(new \DateTime());
            }

            // Ne jamais persister le contenu brut sur l'entité.
            $data->setBase64Content(null);
        }

        return $this->processor->process($data, $operation, $uriVariables, $context);
    }

    private function storeFile(Document $document): void
    {
        $raw = $document->getBase64Content();

        // Supporte les data URI du type "data:application/pdf;base64,XXXX".
        if (str_contains($raw, ',')) {
            $raw = substr($raw, strpos($raw, ',') + 1);
        }

        $decoded = base64_decode($raw, true);
        if ($decoded === false) {
            throw new BadRequestHttpException('Le contenu du fichier (base64) est invalide.');
        }

        // 1) Limite de taille.
        $size = strlen($decoded);
        if ($size === 0) {
            throw new BadRequestHttpException('Le fichier est vide.');
        }
        if ($size > self::MAX_SIZE_BYTES) {
            $maxMo = (int) (self::MAX_SIZE_BYTES / (1024 * 1024));
            throw new BadRequestHttpException(sprintf('Fichier trop volumineux (%d Mo maximum).', $maxMo));
        }

        // 2) Whitelist d'extension.
        $extension = strtolower(pathinfo($document->getOriginalName() ?? '', PATHINFO_EXTENSION));
        if ($extension === '' || !in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            throw new BadRequestHttpException(sprintf(
                'Extension de fichier non autorisée. Extensions acceptées : %s.',
                implode(', ', self::ALLOWED_EXTENSIONS)
            ));
        }

        // 3) Whitelist du type MIME réel (détecté sur le contenu, pas déclaré par le client).
        $detectedMime = (new \finfo(\FILEINFO_MIME_TYPE))->buffer($decoded) ?: 'application/octet-stream';
        if (!in_array($detectedMime, self::ALLOWED_MIME_TYPES, true)) {
            throw new BadRequestHttpException(sprintf('Type de fichier non autorisé (%s).', $detectedMime));
        }
        // Le MIME de confiance est celui détecté sur le contenu.
        $document->setMimeType($detectedMime);

        $fs = new Filesystem();
        if (!$fs->exists($this->documentsDirectory)) {
            $fs->mkdir($this->documentsDirectory, 0775);
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $extension;

        $fs->dumpFile($this->documentsDirectory . '/' . $filename, $decoded);

        // On ne stocke que le nom de fichier ; le chemin absolu est résolu au téléchargement.
        $document->setFilePath($filename);
    }
}
