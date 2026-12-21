<?php

namespace App\Controller;

use App\Controller\BaseController;
use App\Entity\AbsenceDocument;
use App\Service\AbsenceDocumentFileValidator;
use App\Service\ClamAvScanner;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\Routing\Annotation\Route;

class AbsenceDocumentController extends BaseController
{
    #[Route(path: '/absences/document/{id}', name: 'absences.document.index', methods: ['GET'])]
    public function index(Request $request, Session $session): BinaryFileResponse
    {
        $id = $request->attributes->get('id');
        $ad = $this->entityManager->getRepository(AbsenceDocument::class)->find($id);

        $file = new File($ad->getStoragePath());

        $response = new BinaryFileResponse($file);
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $ad->getFilename());

        return $response;
    }

    #[Route(path: '/absences/document/{id}/delete', name: 'absences.document.delete', methods: ['POST'])]
    public function delete(Request $request, Session $session): Response
    {
        if (!$this->csrf_protection($request)) {
            return new Response('CSRF token error', Response::HTTP_FORBIDDEN);
        }

        $id = $request->attributes->get('id');
        $ad = $this->entityManager->getRepository(AbsenceDocument::class)->find($id);

        if (!$ad) {
            return new Response('Document not found', Response::HTTP_NOT_FOUND);
        }

        $ad->deleteFile();
        $this->entityManager->remove($ad);
        $this->entityManager->flush();

        return $this->json(['id' => (int) $id]);
    }

   #[Route(path: '/absences/document/{id_absence}', name: 'absences.document.add', methods: ['POST'])]
    public function add(Request $request, Session $session, ClamAvScanner $scanner, AbsenceDocumentFileValidator $validator): JsonResponse
    {
        if (!$this->csrf_protection($request)) {
            return new JsonResponse(['errors' => ['CSRF token validation failed']], Response::HTTP_FORBIDDEN);
        }

        $id = $request->attributes->get('id_absence');
        $file = $request->files->get('documentFile');
        if (empty($file)) {
            return new JsonResponse(
                ['errors' => ['No files were sent']],
                Response::HTTP_BAD_REQUEST
            );
        }

        $violations = $validator->validate($file);
        if (count($violations) > 0) {
            $errors = array_map(fn ($v) => $v->getMessage(), iterator_to_array($violations));
            return new JsonResponse(
                ['errors' => $errors],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        if ($scanner->isConfigured() && !$scanner->isEnabled()) {
           $this->logger->critical("ClamAV is configured but not available: this file should not have been uploaded"); 
            return new JsonResponse(
                ['errors' => [$this->translator->trans('The uploaded file cannot be scanned.')]],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $filename = $file->getClientOriginalName();
        $storage_id = bin2hex(random_bytes(16));
        $ad = new AbsenceDocument();
        $ad->setAbsenceId($id);
        $ad->setFilename($filename);
        $ad->setStorageId($storage_id);
        $ad->setDate(new \DateTime());
        $this->entityManager->persist($ad);
        $this->entityManager->flush();

        $file->move($ad->getStorageDirectory(), $storage_id);
        if ($scanner->isEnabled()) {
            $scan_file = $ad->getStoragePath();
            $clean = $scanner->scan($scan_file);
            if ($clean == 1) {
                $this->logger->info("ClamAV is enabled and $scan_file is clean");
            } else {
                $this->logger->critical("ClamAV is enabled and $scan_file is unsafe, deleting it");
                # We did not prevent the AbsenceDocument creation, so we can use ->deleteFile();
                $ad->deleteFile();
                $this->entityManager->remove($ad);
                $this->entityManager->flush();
                return new JsonResponse(
                    ['errors' => [$this->translator->trans('The uploaded file contains malware and was deleted')]],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
        }

        $response = new JsonResponse([
            'id' => $ad->getId(),
            'absence_id' => $ad->getAbsenceId(),
            'filename' => $ad->getFilename(),
        ]);

        return $response;
    }

   #[Route(path: '/absences/documents/{id_absence}', name: 'absences.document.list', methods: ['GET'])]
    public function list(Request $request, Session $session): Response
    {
        $id = $request->attributes->get('id_absence');
        $absdocs = $this->entityManager->getRepository(AbsenceDocument::class)->findBy(['absence_id' => $id]);
        $adarray = array();
        foreach ($absdocs as $absdoc) {
            $adarray[] = array('filename' => $absdoc->getFilename(), 'id' => $absdoc->getId());
        }
        $response = new Response();
        $response->setContent(json_encode($adarray));
        $response->headers->set('Content-Type', 'application/json');
        return $response;
    }
}
