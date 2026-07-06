<?php

namespace App\Controller;

use App\Entity\Document;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Sert le fichier d'un Document en téléchargement authentifié.
 * Les fichiers sont stockés hors du dossier public : ils ne sont donc accessibles
 * que via cette opération, soumise au contrôle d'accès global (IS_AUTHENTICATED_FULLY).
 */
class DownloadDocumentController extends AbstractController
{
    public function __construct(private string $documentsDirectory) {}

    public function __invoke(Document $data): Response
    {
        $filePath = $data->getFilePath();
        $absolute = $this->documentsDirectory . '/' . basename((string) $filePath);

        if (!$filePath || !is_file($absolute)) {
            throw new NotFoundHttpException('Aucun fichier associé à ce document.');
        }

        $response = new BinaryFileResponse($absolute);
        $response->setContentDisposition(
            HeaderUtils::DISPOSITION_ATTACHMENT,
            $data->getOriginalName() ?: basename($absolute)
        );

        if ($data->getMimeType()) {
            $response->headers->set('Content-Type', $data->getMimeType());
        }

        return $response;
    }
}
