<?php

namespace App\Service;

/*
 * TODO : Fix site, service, control : test show correct values only in the first colomn
 * TODO : Add Ajax Update
 * TODO : create the migration with empty values
 * mariadb -e "INSERT INTO config (nom, type, valeur, commentaires, categorie, valeurs, technical, ordre) VALUES ('Planning-AfficheAgentsDisponibles', 'boolean', '1', 'MT54891', 'MT54891', '', 0, 10);"
 * mariadb -e "INSERT INTO config (nom, type, valeur, commentaires, categorie, valeurs, technical, ordre) VALUES ('Planning-AfficheAgentsDisponibles-site', 'text', '1', 'MT54891', 'MT54891', '', 0, 10);"
 * mariadb -e "INSERT INTO config (nom, type, valeur, commentaires, categorie, valeurs, technical, ordre) VALUES ('Planning-AfficheAgentsDisponibles-service', 'text', 'SAP', 'MT54891', 'MT54891', '', 0, 10);"
 * mariadb -e "INSERT INTO config (nom, type, valeur, commentaires, categorie, valeurs, technical, ordre) VALUES ('Planning-AfficheAgentsDisponibles-category', 'text', 'Catégorie C', 'MT54891', 'MT54891', '', 0, 10);"
 */


use App\Entity\Agent;
use App\Entity\Config;
use App\Entity\SelectCategories;
use App\Entity\SelectStatus;
use Doctrine\ORM\EntityManagerInterface;

require_once __DIR__ . '/../../legacy/Class/class.conges.php';

class AgentsPlanning {

    private $availables = [];
    private $category;
    private $date;
    private $end;
    private $site;
    private $start;

    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
        $config = $this->entityManager->getRepository(Config::class)->getAll();

        $service = $config['Planning-AfficheAgentsDisponibles-service'] ?? null;
        $this->site = $config['Planning-AfficheAgentsDisponibles-site'] ?? null;
        $this->category = $config['Planning-AfficheAgentsDisponibles-category'] ?? null;

        $this->availables = ($service) ? 
            $this->entityManager->getRepository(Agent::class)->findBy(['service' => $service]) :
            $this->entityManager->getRepository(Agent::class)->findAll();
    }

    public function setDate($date): void
    {
        $this->date = $date;
    }

    public function setStart($start): void
    {
        $this->start = $start;
    }

    public function setEnd($end): void
    {
        $this->end = $end;
    }

    public function getAvailables() {
        return $this->availables;
    }

    public function getNames() {
        $names = array_map(function ($agent) {
            return $agent->getLastName() . ' ' . $agent->getFirstName();
        }, $this->availables);
        return array_values($names);
    }

    // Removes workers that are not available for any reason
    public function removeForAnyReason($start, $end) {
        $this->removeExcluded();
        if ($this->site) {
            $this->keepSite($this->site);
        }
        if ($this->category) {
            $this->keepCategory($this->category);
        }
        $this->removeInactive();
        $this->removeForTimes($start, $end);
        $this->removeForAbsences(true);
        $this->removeForHolidays(true);
        $this->removeForOccupied();
    }

    // Keeps only the workers that belongs to the given category
    public function keepCategory($category) {
        if (!$category) { return; }

        $categoryRepo = $this->entityManager->getRepository(SelectCategories::class)->findOneBy(['valeur' => $category]);
        $categoryId = $categoryRepo ? $categoryRepo->getId() : 0;

        $statuses = [];
        $statusRepo = $this->entityManager->getRepository(SelectStatus::class)->findBy(['categorie' => $categoryId]);
        if ($statusRepo) {
            foreach($statusRepo as $status) {
                $statuses[] = $status->getValue();
            }
        }

        foreach ($this->availables as $agent) {
            if (!in_array($agent->getStatus(), $statuses)) {
                $this->removeById($agent->getId());
            }
        }
    }

    // Keeps only the workers that belongs to the given site
    public function keepSite($site) {
        if (!$site) { return; }
        foreach ($this->availables as $agent) {
            # Agent belongs to site 
            if (!in_array($site, $agent->getSites())) {
                $this->removeById($agent->getId());
            }
        }
    }

    // Removes workers that are excluded by default ("admin admin" and "Tout le monde")
    public function removeExcluded() {
        $this->removeById(1); // Removes "admin admin"
        $this->removeById(2); // Removes "Tout le monde"
    }

    // Removes workers that are inactive
    public function removeInactive() {
        $this->availables = array_filter($this->availables, function($agent, $k) {
            return (!($agent->getActive() != 'Actif'));
        }, ARRAY_FILTER_USE_BOTH);
    }

    // Removes workers that are unavailable during this period
    public function removeForTimes($start, $end) {
        $db = new \db();
        $config = $GLOBALS['config'];
        $d = new \datePl($this->date);
        if ($config['PlanningHebdo']) {
            $p = new \planningHebdo();
            $p->debut=$this->date;
            $p->fin=$this->date;
            $p->valide=true;
            $p->fetch();

            $tempsPlanningHebdo=array();

            if (!empty($p->elements)) {
                foreach ($p->elements as $elem) {
                    $tempsPlanningHebdo[$elem["perso_id"]]=$elem["temps"];
                }
            }
        }

        foreach ($this->availables as $agent) {
            $temps = '';
            if ($config['PlanningHebdo']) {
                if (array_key_exists($agent->getId(), $tempsPlanningHebdo)) {
                    $temps=$tempsPlanningHebdo[$agent->getId()];
                }
            } else {
                // Emploi du temps récupéré à partir de la table personnel
                $temps = $agent->getWorkingHours();
            }
            $day = $d->planning_day_index_for($agent->getId());
            if (!calculSiPresent($start, $end, $temps, $day)) {
                $this->removeById($agent->getId());
            }
        }
    }

    // Removes workers that are already at work during this period
    public function removeForOccupied() {
        $db = new \db();
        $dbprefix = $GLOBALS['config']['dbprefix'];
        $req="SELECT `{$dbprefix}pl_poste`.`perso_id` AS `perso_id` FROM `{$dbprefix}pl_poste` "
        ."INNER JOIN `{$dbprefix}postes` ON `{$dbprefix}pl_poste`.`poste`=`{$dbprefix}postes`.`id` "
        ."WHERE `{$dbprefix}pl_poste`.`debut`<'$this->end' AND `{$dbprefix}pl_poste`.`fin`>'$this->start' "
            ."AND `{$dbprefix}pl_poste`.`date`='$this->date' AND `{$dbprefix}postes`.`bloquant`='1'";

        $db->query($req);
        if ($db->result) {
            foreach ($db->result as $elem) {
                $this->removeById($elem['perso_id']);
            }
        }
    }

    public function removeForAbsences($valid = false) {
        $db = new \db();
        $db->select('absences', 'perso_id,valide', "`debut`<'$this->date $this->end' AND `fin` >'$this->date $this->start'");

        if ($db->result) {
            foreach ($db->result as $elem) {
                if ($elem['valide'] == 0 || ($elem['valide'] > 0 && $valid == true)) {
                    $this->removeById($elem['perso_id']);
                }
            }
        }
    }

    public function removeForHolidays($valid = false) {
        $config = $GLOBALS['config'];
        if (!$config['Conges-Enable']) { return; }
        $c=new conges();
        $c->debut="$this->date $this->start";
        $c->fin="$this->date $this->end";
        $c->valide=$valid;
        $c->supprime = false;
        $c->information = false;
        $c->bornesExclues=true;
        $c->fetch();

        foreach ($c->elements as $elem) {
            if ($elem['valide'] == 0 || ($elem['valide'] > 0 && $valid == true)) {
                $this->removeById($elem['perso_id']);
            }
        }
    }

    // Removes a worker from the availables list
    private function removeById($id) {
        if (!$id) { return; }
        $this->availables = array_filter($this->availables, function($agent, $k) use($id) {
            return (!($agent->getId() == $id));
        }, ARRAY_FILTER_USE_BOTH);
    }
}
