<?php

namespace App\Controller;

use App\Controller\BaseController;
use App\Entity\AbsenceReason;
use App\Entity\ClosingDay;
use App\Planno\DateTime\TimeSlot;
use DateTime;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\Routing\Annotation\Route;

class CalendarController extends BaseController
{
    #[Route(path: 'calendar', name: 'calendar.index', methods: ['GET'])]
    public function index(Request $request, Session $session): Response
    {
        $start = $this->initDate('debut', 'calendarStart', 'last monday');
        $end = $this->initDate('fin', 'calendarEnd', 'next sunday');

        $startSQL = $start->format('Y-m-d');
        $endSQL = $end->format('Y-m-d');
        
        if (empty($session->get('calendarUserId'))) {
            $session->set('calendarUserId', $session->get('loginId'));
        }

        $admin = in_array(3, $GLOBALS['droits']);
        $perso_id = $admin ? $request->query->getInt('perso_id', $session->get('calendarUserId')) : $session->get('loginId');

        $session->set('calendarUserId', $perso_id);
        $nonValides = $this->config('Agenda-Plannings-Non-Valides');

        //PlanningHebdo et EDTSamedi étant incompatibles, EDTSamedi est désactivé si PlanningHebdo est activé
        if($this->config('PlanningHebdo')){
            $this->config('EDTSamedi',0);
        }

        //Sélection du personnel pour le menu déroulant
        $agent = null;
        $db = new \db();
        $db->query("SELECT * FROM `{$GLOBALS['dbprefix']}personnel` WHERE actif='Actif' AND id > 2 ORDER by `nom`,`prenom`;");
        $agents = $db->result;

        if(is_array($agents)){
            foreach ($agents as $elem){
                if($elem['id'] == $perso_id){
                    $agent = $elem['nom']." ".$elem['prenom'];
                    break;
                }
            }
        }

        // Jours fériés
        $closingDays = $this->entityManager->getRepository(ClosingDay::class)->findByDateRange($startSQL, $endSQL);

        //Sélection des horaires de travail
        //$temps = emploi du temps
        $temps = array();

        $db = new \db();
        $db->select2("personnel","temps", array("id"=> $perso_id));

        if (!empty($db->result[0]['temps'])) {
            $temps = json_decode(html_entity_decode($db->result[0]['temps'], ENT_QUOTES|ENT_IGNORE, 'UTF-8'), true);
        }

        // Teleworking reasons
        $teleworkingReasons = $this->entityManager->getRepository(AbsenceReason::class)
            ->getRemoteWorkingDescriptions();

        // Sélection des absences
        $filter = $this->config('Absences-validation')?"AND `valide`>0":null;
        $db = new \db();
        $db->select("absences",null, "`perso_id`='$perso_id' $filter");
        $absences = $db->result; //absences = tableau d'absences

        //Plannings verrouillés
        $verrou = array();
        $nbSites = $this->config('Multisites-nombre');
        for ($i = 1; $i <= $nbSites; $i++){
            $verrou[$i]=array();
        }

        $db = new \db();
        $db->select2("pl_poste_verrou", array("site","date"), array("verrou2"=>">0", "date"=>"BETWEEN $startSQL AND $endSQL"));
        if ($db->result) {
            foreach ($db->result as $elem) {
                $verrou[$elem['site']][]=$elem['date'];
            }
        }

        //Sélection des postes occupés
        $db = new \db();
        $db->selectInnerJoin(
            array("pl_poste", "poste"),
            array("postes", "id"),
            array("date","debut","fin","absent","site"),
            array(array('name' => 'nom', 'as' => 'poste'), 'teleworking'),
            array("perso_id"=>$perso_id, "date"=>"BETWEEN $startSQL AND $endSQL"),
            array(),
            "ORDER BY date, debut, fin, site, poste"
        );
        $postes = $db->result;

        // Affiche des cellules vides devant le premier jour demandé de façon à avoir les lundis dans la première colonne
        $d = new \datePl($startSQL);
        $cellsBefore = $d->position>0?$d->position-1:6;

        $nb = $cellsBefore;
        $current = $startSQL;
        $days = array();
        while ($current <= $endSQL) {
            $current_postes = array();
            $date_tab = explode("-", $current);
            $date_aff = $current;
            $jour = date("w", strtotime($current))-1;
            $d = new \datePl($current);
            $semaine = $d->semaine;
            $j1 = $d->dates[0];

            if ($jour < 0) {
                $jour = 6;
            }

            // Si utilisation d'un planning pour les semaines sans samedi et un planning pour les semaines avec samedi travaillé
            if ($this->config('EDTSamedi')) {
                // Pour chaque agent, recherche si la semaine courante est avec samedi travaillé ou non
                $p = new \personnel();
                $p->fetchEDTSamedi($perso_id, $j1, $j1);
                $jour += $p->offset;
            } else {
                $jour += ($d->semaine3 - 1) * 7;
            }

            // Horaires de travail si le module PlanningHebdo est activé
            if ($this->config('PlanningHebdo')) {
                include_once __DIR__ . '/../../legacy/Class/class.planningHebdo.php';
                $p = new \planningHebdo();
                $p->perso_id = $perso_id;
                $p->debut = $current;
                $p->fin = $current;
                $p->valide = true;
                $p->fetch();
                if (empty($p->elements)) {
                    $temps = array();
                } else {
                    $temps = $p->elements[0]['temps'];
                    $week_number = $p->elements[0]['nb_semaine'];
                    $jour = $d->planning_day_index_for($perso_id, $week_number);
                }
            }
            $horaires = null;
            if (is_array($temps) and array_key_exists($jour, $temps)) {
                $horaires = $temps[$jour];
            }

            $current_date = ucfirst($d->jour_complet);
            if (is_array($postes)) {
                foreach ($postes as $elem) {
                    if ($elem['date'] == $current and (in_array($current, $verrou[$elem['site']]) or $nonValides)) {
                        // Contrôle des absences depuis la table absence
                        if (is_array($absences)) {
                            foreach ($absences as $a) {
                                if ($a['debut'] < $elem['date'].' '.$elem['fin'] and $a['fin'] > $elem['date'].' '.$elem['debut']) {
                                    if ($elem['teleworking'] and in_array($a['motif'], $teleworkingReasons)) {
                                        continue;
                                    }

                                    $elem['absent'] = 1;
                                    break;
                                }
                            }
                        }
                        $current_postes[] = $elem;
                    }
                }
            }

            $current_abs = array();
            if (is_array($absences)) {
                foreach ($absences as $elem) {
                    $abs_deb = substr($elem['debut'], 0, 10);
                    $abs_fin = substr($elem['fin'], 0, 10);
                    if (($abs_deb < $current and $abs_fin>$current) or $abs_deb==$current or $abs_fin==$current) {
                        $current_abs[] = $elem;
                    }
                }
            }
            $closed = false;
            $nom = null;
            // Jours fériés : affiche Bibliothèque fermée et passe au jour suivant
            if (array_key_exists($current, $closingDays) and $closingDays[$current]->isClosed()) {
                $closed = true;
                $nom = $closingDays[$current]->getName();
            }

            // Si l'agent est absent : affiche s'il est absent toute la journée ou ses heures d'absence
            $absent = false;
            $absences_affichage = array();

            /**
             * @var TimeSlot[] All time slots where the agent is away (absent or in holiday)
             */
            $awayTimeSlots = [];

            // Absences are passed as structured data: the reason is displayed in the template
            // with the filter absenceReason (reason details, parameter Absences-ShowReasonDetails)
            foreach ($current_abs as $elem) {
                if ($elem['debut'] <= $current." 00:00:00" and $elem['fin'] >= $current." 23:59:59") {
                    $absent = true;
                    $absences_affichage[] = ['when' => 'Toute la journée', 'absence' => $elem];
                } elseif (substr($elem['debut'], 0, 10) == $current and substr($elem['fin'], 0, 10)==$current) {
                    $deb = heure2(substr($elem['debut'], -8));
                    $fi = heure2(substr($elem['fin'], -8));
                    $absences_affichage[] = ['when' => "De $deb à $fi", 'absence' => $elem];
                } elseif (substr($elem['debut'], 0, 10) == $current and $elem['fin'] >= $current." 23:59:59") {
                    $deb = heure2(substr($elem['debut'], -8));
                    $absences_affichage[] = ['when' => "À partir de $deb", 'absence' => $elem];
                } elseif ($elem['debut'] <= $current." 00:00:00" and substr($elem['fin'], 0, 10)==$current) {
                    $fi = heure2(substr($elem['fin'], -8));
                    $absences_affichage[] = ['when' => "Jusqu'à $fi", 'absence' => $elem];
                } else {
                    $absences_affichage[] = ['when' => "{$elem['debut']} → {$elem['fin']}", 'absence' => $elem];
                }

                $awayTimeSlots[] = TimeSlot::createFromFormat('Y-m-d H:i:s', $elem['debut'], $elem['fin']);
            }

            // Intégration des congés
            if ($this->config('Conges-Enable')) {
                include_once __DIR__ . '/../../legacy/Class/class.conges.php';
                $c=new \conges();
                $c->perso_id = $perso_id;
                $c->debut = $current." 00:00:00";
                $c->fin = $current." 23:59:59";
                $c->valide = true;
                $c->fetch();
                $conges_affichage = array();

                if (!empty($c->elements)) {
                    for ($i = 0;$i < count($c->elements); $i++) {
                        $conge = $c->elements[$i];
                        // Si en congé toute la journée, n'affiche pas les horaires de présence habituels et les absences enregistrées
                        // (remplace le message d'absence)
                        if ($conge['debut'] <= $current." 00:00:00" and $conge['fin'] >= $current." 23:59:59") {
                            $absent = true;
                            $conges_affichage[] = "Toute la journée : Congé";
                        } elseif (substr($conge['debut'], 0, 10) == $current and substr($conge['fin'], 0, 10)==$current) {
                            $deb = heure2(substr($conge['debut'], -8));
                            $fi = heure2(substr($conge['fin'], -8));
                            $conges_affichage[] = "De $deb à $fi : Congé";
                        } elseif (substr($conge['debut'], 0, 10) == $current and $conge['fin'] >= $current." 23:59:59") {
                            $deb = heure2(substr($conge['debut'], -8));
                            $conges_affichage[] = "À partir de $deb : Congé";
                        } elseif ($conge['debut'] <= $current." 00:00:00" and substr($conge['fin'], 0, 10) == $current) {
                            $fi = heure2(substr($conge['fin'], -8));
                            $conges_affichage[] = "Jusqu'à $fi : Congé";
                        } else {
                            $conges_affichage[] = "{$conge['debut']} → {$conge['fin']} : Congé";
                        }
                        // Modifie l'index "absent" du tableau $current_postes pour barrer les postes concernés par le congé
                        for ($j = 0; $j < count($current_postes); $j++) {
                            if ($current." ".$current_postes[$j]['debut'] < $conge['fin'] and $current." ".$current_postes[$j]['fin'] > $conge['debut']) {
                                $current_postes[$j]['absent'] = 1;
                            }
                        }

                        $awayTimeSlots[] = TimeSlot::createFromFormat('Y-m-d H:i:s', $conge['debut'], $conge['fin']);
                    }
                }
                // Si congé sur une partie de la journée seulement, complète le message d'absence
                if (!empty($conges_affichage)) {
                    $absences_affichage = array_merge($absences_affichage, $conges_affichage);
                }
            }
            // Si l'agent n'est pas absent toute la journée : affiche ses heures de présences
            $presence = array();
            if (!$absent) {
                $site_name = $this->config('Multisites-site1');
                $site = 1;
                if ($nbSites > 1 and isset($horaires[4])) {
                    $site = $horaires[4];
                    $site_name = $site != '-1' ? $this->config("Multisites-site$site") : '';
                }
                $schedule = array();

                // $horaires is indexed like this:
                // 0: start of day
                // 1: start of 1st break
                // 2: end of 1st break
                // 3: end of day
                // 4: site
                // 5: start of 2nd break
                // 6: end of 2nd break

                if (!empty($horaires[0]) and !empty($horaires[1])) {
                    $schedule[] = array(
                        'begin' => $horaires[0],
                        'end'=> $horaires[1],
                    );
                } elseif (!empty($horaires[0]) and !empty($horaires[5])) {
                    $schedule[] = array(
                        'begin' => $horaires[0],
                        'end'=> $horaires[5],
                    );
                } elseif (!empty($horaires[0]) and !empty($horaires[3])) {
                    $schedule[] = array(
                        'begin' => $horaires[0],
                        'end'=> $horaires[3],
                    );
                }

                if (!empty($horaires[2]) and !empty($horaires[5])) {
                    $schedule[] = array(
                        'begin' => $horaires[2],
                        'end'=> $horaires[5],
                    );
                } elseif (!empty($horaires[2]) and !empty($horaires[3])) {
                    $schedule[] = array(
                        'begin' => $horaires[2],
                        'end'=> $horaires[3],
                    );
                }

                if (!empty($horaires[6]) and !empty($horaires[3])) {
                    $schedule[] = array(
                        'begin' => $horaires[6],
                        'end'=> $horaires[3],
                    );
                }

                // Remove hours where the agent is away
                $awayTimeSlots = TimeSlot::merge($awayTimeSlots);
                $schedule = array_filter($schedule, function ($s) use ($current, $awayTimeSlots): bool {
                    $begin = new DateTime(sprintf('%s %s', $current, $s['begin']));
                    $end = new DateTime(sprintf('%s %s', $current, $s['end']));
                    foreach ($awayTimeSlots as $awayTimeSlot) {
                        if ($awayTimeSlot->includes($begin) && $awayTimeSlot->includes($end)) {
                            return false;
                        }
                    }
                    return true;
                });
                $schedule = array_values($schedule);

                if (!empty($schedule)) {
                    $schedule = array_map(fn ($s): array => ['begin' => heure2($s['begin']), 'end' => heure2($s['end'])], $schedule);
                    $presence = array(
                        'site_name' => $site_name,
                        'site'      => $site,
                        'schedule'  => $schedule
                    );
                }
            }
            // Affichage des absences
            if (!empty($absences_affichage)) {
                $nbAbs = count($absences_affichage);
            }

            $positions = array();
            if (!empty($current_postes)) {
            //Regroupe les horaires des mêmes postes
                $tmp = array();
                $j = 0;
                for ($i = 0; $i < count($current_postes); $i++) {
                    $current_postes[$i]['absent'] = $current_postes[$i]['absent'] == 1;

                    if ($i == 0) {
                        $tmp[$j] = $current_postes[$i];
                    } else {
                        if ($current_postes[$i]['site'] == $tmp[$j]['site'] and $current_postes[$i]['poste'] == $tmp[$j]['poste'] and $current_postes[$i]['absent'] == $tmp[$j]['absent'] and $current_postes[$i]['debut'] == $tmp[$j]['fin']){
                            $tmp[$j]['fin'] = $current_postes[$i]['fin'];
                        } else {
                            $j++;
                            $tmp[$j] = $current_postes[$i];
                        }
                    }

                }

                $current_postes = $tmp;
                foreach ($current_postes as $elem) {
                    $pos_name = $elem['poste'];
                    $pos_absent = $elem['absent'] == 1;
                    $heure = heure2($elem['debut'])." - ".heure2($elem['fin']);
                    $positions[] = array(
                        "name"   => $pos_name,
                        "absent" => $pos_absent,
                        "hour"   => $heure
                    );
                }
            }

            $days[] = array(
                "aff"      => $date_aff,
                "closed"   => $closed,
                "name"     => $nom,
                "presence" => $presence,
                "absence"  => $absences_affichage,
                "position" => $positions,
                "nb"       => $nb
            );
            $nb++;
            $current=date("Y-m-d", mktime(0, 0, 0, $date_tab[1], $date_tab[2]+1, $date_tab[0]));

        }
        //Cellules vides à la fin pour aller jusqu'au dimanche
        $d = new \datePl($endSQL);
        $cellsAfter = $d->position > 0 ? 7-$d->position : 0;

        if ($agent) {
            $title = $this->translator->trans('Calendar for %username% from %start% to %end%', [
                '%username%' => $agent,
                '%start%' => $start->format('d/m/Y'),
                '%end%' => $end->format('d/m/Y'),
            ]);
        } else {
            $title = $this->translator->trans('Calendar');
        }

        $this->templateParams([
            'admin'       => $admin,
            'agent'       => $agent,
            'agents'      => $agents,
            'begin'       => $start->format('d/m/Y'),
            'cellsAfter'  => $cellsAfter,
            'cellsBefore' => $cellsBefore,
            'days'        => $days,
            'end'         => $end->format('d/m/Y'),
            'nbSites'     => $nbSites,
            'perso_id'    => $perso_id,
            'title'       => $title,
        ]);

        return $this->output('calendar/index.html.twig');
    }
}

?>
