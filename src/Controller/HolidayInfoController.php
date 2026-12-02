<?php

namespace App\Controller;

use App\Controller\BaseController;
use App\Entity\HolidayInfo;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\Routing\Annotation\Route;

require_once(__DIR__ . '/../../legacy/Class/class.conges.php');

class HolidayInfoController extends BaseController
{
    #[Route(path: '/holiday-info/{reset?}', name: 'holiday_info.index', methods: ['GET'], requirements: ['reset' => 'reset'])]
    public function index(Request $request, Session $session, EntityManagerInterface $em): Response
    {
        if ($this->config('Conges-Enable') == 0 ) {
            return $this->redirectToRoute('access-denied');
        }

        if (!$this->isAdmin()) {
            return $this->redirectToRoute('access-denied');
        }

        $start = $this->initDate('start', 'HolidayInfoStart');
        $end = $this->initDate('end', 'HolidayInfoEnd', '+1 year');

        $info = $em->getRepository(HolidayInfo::class)->findByDateRange($start, $end);

        $this->templateParams([
            'info' => $info,
            'start' => $start,
            'end' => $end,
            'title' => 'Holiday information',
        ]);

        return $this->output('holidayInfo/index.html.twig');
    }

    #[Route(path: '/holiday-info/add', name: 'holiday_info.add', methods: ['GET'])]
    public function add(Request $request): Response
    {
        if(!$this->isAdmin() || $this->config('Conges-Enable') == 0 ) {
            return $this->redirectToRoute('access-denied');
        }

        $this->templateParams([
            'id'    => null,
            'debut' => null,
            'fin'   => null,
            'texte' => null,
            'title' => 'Holiday information',
        ]);

        return $this->output('holidayInfo/edit.html.twig');
    }

    #[Route(path: '/holiday-info/{id<\d+>}', name: 'holiday_info.edit', methods: ['GET'])]
    public function edit(Request $request): Response
    {
        if(!$this->isAdmin()){
            return $this->redirectToRoute('access-denied');
        }

        $id = $request->get('id');

        $db = new \db();
        $db->select("conges_infos", "*", "id='$id'");
        $debut = dateFr($db->result[0]['debut']);
        $fin = dateFr($db->result[0]['fin']);
        $texte = $db->result[0]['texte'];

        $this->templateParams([
            'id'     => $id,
            'debut'  => $debut,
            'fin'    => $fin,
            'texte'  => $texte,
            'title' => 'Holiday information',
        ]);

        return $this->output('holidayInfo/edit.html.twig');
    }

    #[Route(path: '/holiday-info', name: 'holiday_info.update', methods: ['POST'])]
    public function save(Request $request, Session $session): RedirectResponse
    {
        if(!$this->isAdmin()){
            return $this->redirectToRoute('access-denied');
        }

        $CSRFToken = $request->request->get('CSRFToken');

        $id = $request->get('id');
        $debut = $request->get('debut');
        $fin = $request->get('fin');

        if (empty($fin)) {
          $fin = $debut;
        }

        $texte = $request->get('texte');

        $db = new \db();
        $db->CSRFToken = $CSRFToken;

        if ($id) {
            $db->update("conges_infos", array("debut"=>dateSQL($debut),"fin"=>dateSQL($fin),"texte"=>$texte), array("id"=>$id));
            $flash = "L'information a bien été modifiée.";
        } else {
            $db->CSRFToken = $CSRFToken;
            $db->insert("conges_infos", array("debut"=>dateSQL($debut),"fin"=>dateSQL($fin),"texte"=>$texte));
            $flash = "L'information a bien été enregistrée.";
        }

        $session->getFlashBag()->add('notice', $flash);
        return $this->redirectToRoute('holiday_info.index');
    }

    #[Route(path: '/holiday-info/{id<\d+>}/delete', name: 'holiday_info.delete', methods: ['POST'])]
    public function delete(Request $request): RedirectResponse
    {
        if (!$this->csrf_protection($request)) {
            $session->set('AccessDeniedReason', 'CSRF');
            return $this->redirectToRoute('access-denied');
        }

        if (!$this->isAdmin()) {
            return $this->redirectToRoute('access-denied');
        }

        $id = $request->attributes->getInt('id');

        $info = $this->entityManager->getRepository(HolidayInfo::class)->find($id);
        $this->entityManager->remove($info);
        $this->entityManager->flush();

        $this->addFlash('notice', "L'information a bien été supprimée.");

        return $this->redirectToRoute('holiday_info.index');
    }

    private function isAdmin(): bool
    {
        $droits = $GLOBALS['droits'];

        for ($i = 1; $i <= $this->config('Multisites-nombre') ; $i++) {
            if (in_array((400+$i), $droits) or in_array((600+$i), $droits)) {
                return true;
            }
        }

        return false;
    }
}
