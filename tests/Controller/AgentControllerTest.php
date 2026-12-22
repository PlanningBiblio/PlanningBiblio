<?php

use App\Entity\Agent;
use App\Entity\SaturdayWorkingHours;
use Tests\FixtureBuilder;
use Tests\PLBWebTestCase; 

class AgentControllerTest extends PLBWebTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->config->setParam('Hamac-csv', '');
        $this->builder->delete(Agent::class);
    }

    public function testAddPost(): void
    {
        global $entityManager;

        $GLOBALS['config']['Multisites-nombre'] = 1;
        $GLOBALS['config']['Auth-LoginLayout'] = 'firstname.lastname';

        $builder = new FixtureBuilder();
        $builder->delete(Agent::class);
        $agent = $builder->build(Agent::class, array(
            'login' => 'jdupont', 'nom' => 'Dupont', 'prenom' => 'Jean',
            'mail' => 'jdupont@mail.fr', 'droits' => array(21,100,99,4)
        ));

        $this->logInAgent($agent, $agent->getACL());

        $start = date('d/m/Y', strtotime(' -3 day'));
        $end = date('d/m/Y', strtotime(' +3 day'));

        // Get CSRFToken
        $crawler = $this->client->request('GET', '/agent/add');
        $extract_result = $crawler->filter('input#_token')->extract(array('value'));
        $token = $extract_result[0];

        $formData = [
            '_token' => $token,
            'nom' => 'Boivin',
            'prenom' => 'Karel',
            'login' => 'karel.boivin',
            'droits' => array(100,99),
            'mail' => 'kboivin@mail.fr',
            'statut' => 'cbjncdk',
            'categorie' => 'dadczz',
            'service' => 'zedcscq',
            'arrivee' => $start,
            'depart' => $end,
            'postes' => '[]',
            'action' => 'add',
            'actif' => 1,
            'commentaires' => '',
            'last_login' => '',
            'heures_hebdo' => '',
            'heures_travail' => '',
            'sites' => [2, 4],
            'temps' => '',
            'informations' => '',
            'recup' => '',
            'supprime' => '',
            'mailsResponsables' => '',
            'matricule' => '',
            'code_ics' => '',
            'url_ics' => '',
            'check_ics' => '',
            'check_hamac' => '',
            'conges_credit' => '',
            'conges_reliquat' => '',
            'conges_anticipation' => '',
            'comp_time' => '',
            'conges_annuel' => '',
            'managers' => '',
            'managed' => '',
        ];

        $this->client->request('POST', '/agent', $formData);

        $info = $entityManager->getRepository(Agent::class)->findOneBy(array('nom' => 'Boivin'));

        $this->assertEquals('karel.boivin', $info->getLogin(), 'login');
        $this->assertEquals('Boivin', $info->getLastname(), 'nom');
        $this->assertEquals('Karel', $info->getFirstname(), 'prenom');
        $this->assertEquals('kboivin@mail.fr', $info->getMail(), 'mail');
        $this->assertEquals($start, $info->getArrival()->format("d/m/Y"), 'arrivee');
        $this->assertEquals($end, $info->getDeparture()->format("d/m/Y"), 'depart');

        // Test with wront CSRF Token
        $formData['_token'] .= 'wrong token';
        $formData['login'] = 'new.user';

        $this->client->request('POST', '/agent', $formData);
        $this->assertEquals($this->client->getResponse()->getStatusCode(), 302, 'Wrong CSRF Token returns 302');

        $info = $entityManager->getRepository(Agent::class)->findOneBy(['login' => 'new.user']);
        $this->assertNull($info, 'Wrong CSRF Token, Agent is not created');
    }

    public function testAddFormElement(): void {
        $GLOBALS['config']['Multisites-nombre'] = 1;
        $GLOBALS['config']['Granularite'] = 30;
        $GLOBALS['config']['LDAP-Host'] = '';
        $GLOBALS['config']['LDAP-Suffix'] = '';


        $kboivin = $this->builder->build(Agent::class, array(
            'login' => 'kboivin', 'nom' => 'Boivin', 'prenom' => 'Karel',
            'sites' => ["1"], 'droits' => array(21,100,99,4)
        ));

        $this->logInAgent($kboivin, $kboivin->getACL());
        $crawler = $this->client->request('GET', '/agent');

        $result = $crawler->filterXPath('//table[@id="tableAgents"]/thead');
        $this->assertStringContainsString('Nom', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Prénom', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Heures', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Statut', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Service', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Arrivée', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Départ', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Accès', $result->text('Node does not exist', false));

        $this->assertStringNotContainsString('Sites', $result->text('Node does not exist', false));

        $this->assertDirectoryDoesNotExist('//input[@value="Import LDAP"]');

        $result = $crawler->filterXPath('//style[@class="margin-bottom:10px;"]/tr/td')->eq(5);

        $this->assertEmpty($result);

        //test multisites
        $GLOBALS['config']['Multisites-nombre'] = 4;
        $GLOBALS['config']['Grannularite'] = 1;
        $GLOBALS['config']['LDAP-Host'] = '';
        $GLOBALS['config']['LDAP-Suffix'] = '';

        $crawler = $this->client->request('GET', '/agent');

        $this->assertDirectoryDoesNotExist('//input[@value="Import LDAP"]');

        $result = $crawler->filterXPath('//table[@id="tableAgents"]/thead');

        $this->assertStringContainsString('Sites', $result->text('Node does not exist', false));

        //test LDAP host and suffix
        $GLOBALS['config']['Multisites-nombre'] = 4;
        $GLOBALS['config']['Grannularite'] = 1;
        $GLOBALS['config']['LDAP-Host'] = '192.168.1.100';
        $GLOBALS['config']['LDAP-Suffix'] = 'dn: dc=my-domain,dc=com objectclass: dcObject objectclass: organization';

        $crawler = $this->client->request('GET', '/agent');

        $result = $crawler->filterXPath('//input[@class="btn btn-secondary"]');

        $this->assertEquals('Import LDAP', $result->attr('value'));

        //test Granularite

        $GLOBALS['config']['Granularite'] = 30;

        $result = $crawler->filterXPath('//select[@name="heures_travail"]/option');
        $this->assertEquals('1h00', $result->eq(2)->text('Node does not exist', false));
        $this->assertEquals('1h30', $result->eq(3)->text('Node does not exist', false));

        $GLOBALS['config']['Granularite'] = 5;

        $crawler = $this->client->request('GET', '/agent');

        $result = $crawler->filterXPath('//select[@name="heures_travail"]/option');
        $this->assertEquals('1h00', $result->eq(2)->text('Node does not exist', false));
        $this->assertEquals('1h05', $result->eq(3)->text('Node does not exist', false));

        $GLOBALS['config']['Granularite'] = 15;

        $crawler = $this->client->request('GET', '/agent');

        $result = $crawler->filterXPath('//select[@name="heures_travail"]/option');
        $this->assertEquals('1h00', $result->eq(2)->text('Node does not exist', false));
        $this->assertEquals('1h15', $result->eq(3)->text('Node does not exist', false));
    }

    public function testEditFormElement(): void {

        $GLOBALS['config']['Multisites-nombre'] = 2;
        $GLOBALS['config']['Multisites-site1'] = 'Site 1';
        $GLOBALS['config']['Multisites-site2'] = 'Site 2';
        $GLOBALS['config']['Granularite'] = 30;
        $GLOBALS['config']['LDAP-Host'] = '';
        $GLOBALS['config']['LDAP-Suffix'] = '';
        $GLOBALS['config']['Conges-Enable'] = 1;
        $GLOBALS['config']['PlanningHebdo'] = 0;
        $GLOBALS['config']['MSGraph-ClientID'] = '';

        $jdupont = $this->builder->build(Agent::class, array(
            'login' => 'jdupont', 'nom' => 'Dupont', 'prenom' => 'Jean',
            'sites' => ["1"], 'droits' => array(100,99)
        ));

        $kboivin = $this->builder->build(Agent::class, array(
            'login' => 'kboivin', 'nom' => 'Boivin', 'prenom' => 'Karel',
            'sites' => ["1"], 'droits' => array(21,100,99,4)
        ));

        $id = $jdupont->getId();

        $this->logInAgent($kboivin, $kboivin->getACL());
        $crawler = $this->client->request('GET', "/agent/$id");

        $this->assertSelectorTextContains('h3', 'Dupont Jean');

        ///////INFOS GENERALES/////////

        $result = $crawler->filter('ul.nav-tabs li button');

        $this->assertStringContainsString('Infos générales', $result->eq(0)->text('Node does not exist', false));
        $this->assertStringContainsString('Activités', $result->eq(1)->text('Node does not exist', false));
        $this->assertStringContainsString('Heures de présence', $result->eq(2)->text('Node does not exist', false));
        $this->assertStringContainsString('Congés', $result->eq(3)->text('Node does not exist', false));
        $this->assertStringContainsString('Droits d\'accès', $result->eq(4)->text('Node does not exist', false));
        $this->assertStringContainsString('Annuler', $result->eq(5)->text('Node does not exist', false));
        $this->assertStringContainsString('Valider', $result->eq(6)->text('Node does not exist', false));

        $result = $crawler->filterXPath('//table[@style="width:90%;"]');

        $this->assertStringContainsString('Nom :', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Prénom :', $result->text('Node does not exist', false));
        $this->assertStringContainsString('E-mail :', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Statut :', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Contrat :', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Service de rattachement:', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Heures de service public par semaine:', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Heures de travail par semaine:', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Service public / Administratif :', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Sites :', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Date d\'arrivée', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Date de départ', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Matricule :', $result->text('Node does not exist', false));
        $this->assertStringContainsString('E-mails des responsables :', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Informations :', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Identifiant :', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Identifiant :', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Site 1', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Site 2', $result->text('Node does not exist', false));

        $result = $crawler->filterXPath('//input[@name="nom"]');
        $this->assertEquals('Dupont', $result->attr('value'));

        $result = $crawler->filterXPath('//input[@name="prenom"]');
        $this->assertEquals('Jean', $result->attr('value'));

        $result = $crawler->filterXPath('//input[@name="sites[]"]')->eq(0);
        $this->assertNotNull($result->attr('checked'), 'The site 1 checkbox should be checked');

        $result = $crawler->filterXPath('//input[@name="sites[]"]')->eq(1);
        $this->assertNull($result->attr('checked'), 'The site 2 checkbox should not be checked');

        $result = $crawler->filterXPath('//input[@id="login"]');
        $this->assertEquals('jdupont', $result->attr('value'));

        ///////ACTIVITES/////////

        $result = $crawler->filterXPath('//b');
        $this->assertEquals('Activités disponibles', $result->text('Node does not exist', false));

        $this->assertEquals('Activités attribuées', $result->eq(1)->text('Node does not exist', false));

        $result = $crawler->filterXPath('//div[@id="dispo_div"]');
        $this->assertStringContainsString('Assistance audiovisuel', $result->text('Node does not exist', false));

        $result = $crawler->filterXPath('//td[@style="padding-top:100px;"]/input[@type="button"]');
        $this->assertEquals('Attribuer >>', $result->attr('value'));
        $this->assertEquals('Attribuer Tout >>', $result->eq(1)->attr('value'));
        $this->assertEquals('<< Supprimer', $result->eq(2)->attr('value'));
        $this->assertEquals('<< Supprimer Tout', $result->eq(3)->attr('value'));

        ///////HdP/////////

        $result = $crawler->filterXPath('//div[@id="temps"]');

        $this->assertStringContainsString('Heure d\'arrivée', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Début de pause', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Fin de pause', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Heure de départ', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Site', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Temps', $result->text('Node does not exist', false));

        $this->assertStringContainsString('Lundi', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Mardi', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Mercredi', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Jeudi', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Vendredi', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Samedi', $result->text('Node does not exist', false));

        //////Congés/////////

        $result = $crawler->filterXPath('//div[@id="conges"]');

        $this->assertStringContainsString('Nombre d\'heures de congés par an :', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Crédit d\'heures de congés actuel :', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Reliquat de congés :', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Solde débiteur :', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Récupérations :', $result->text('Node does not exist', false));

        //////Rights/////////

        $result = $crawler->filterXPath('//div[@id="access"]/h3');

        $this->assertEquals('Absences', $result->eq(1)->text('Node does not exist', false));
        $this->assertEquals('Agendas', $result->eq(2)->text('Node does not exist', false));
        $this->assertEquals('Agents', $result->eq(3)->text('Node does not exist', false));
        $this->assertEquals('Planning', $result->eq(4)->text('Node does not exist', false));
        $this->assertEquals('Postes', $result->eq(5)->text('Node does not exist', false));
        $this->assertEquals('Statistiques', $result->eq(6)->text('Node does not exist', false));
        $this->assertEquals('Divers', $result->eq(7)->text('Node does not exist', false));

        $result = $crawler->filterXPath('//div[@id="access"]/table/tbody/tr/td/h3');
        $this->assertEquals('Absences', $result->eq(0)->text('Node does not exist', false));
        $this->assertEquals('Congés', $result->eq(1)->text('Node does not exist', false));
        $this->assertEquals('Planning', $result->eq(2)->text('Node does not exist', false));

        $result = $crawler->filterXPath("//div[@id='access']");
        $this->assertStringContainsString('Modifier ses propres absences', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Enregistrement d\'absences pour plusieurs agents', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Gestion des absences, validation niveau 1', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Gestion des absences, pièces justificatives', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Voir les agendas de tous', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Voir les fiches des agents', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Gestion des agents', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Gestion des congés, validation niveau 1', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Gestion des congés, validation niveau 2', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Modification des plannings', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Griser les cellules des plannings', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Modification des commentaires des plannings', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Configuration des tableaux', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Gestion des postes', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Accès aux statistiques', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Accès aux statistiques Présents / Absents', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Gestion des jours fériés', $result->text('Node does not exist', false));
        $this->assertStringContainsString('Informations', $result->text('Node does not exist', false));


        // Remove a site name
        $GLOBALS['config']['Multisites-site2'] = '';

        $crawler = $this->client->request('GET', "/agent/$id");
        $result = $crawler->filterXPath('//table[@style="width:90%;"]');

        $this->assertStringContainsString('Site 1', $result->text('Node does not exist', false));
        $this->assertStringNotContainsString('Site 2', $result->text('Node does not exist', false));

    }

    public function testAddEDTSamediOffPost(): void
    {
        $entityManager = $this->entityManager;

        $configEDTSamedi = $this->config->findOneBy(['nom' => 'EDTSamedi']);
        $configPLHebdo = $this->config->findOneBy(['nom' => 'PlanningHebdo']);

        $configEDTSamedi->setValue('0');
        $configPLHebdo->setValue('0');

        $entityManager->persist($configEDTSamedi);
        $entityManager->persist($configPLHebdo);
        $entityManager->flush();

        $builder = new FixtureBuilder();
        $builder->delete(Agent::class);
        $agent = $builder->build(Agent::class, [
            'login' => 'jdupont', 'nom' => 'Dupont', 'prenom' => 'Jean',
            'mail' => 'jdupont@mail.fr', 'droits' => [4,21,99,100]
        ]);

        $this->logInAgent($agent, $agent->getACL());

        // Get CSRFToken
        $crawler = $this->client->request('GET', '/agent/add');
        $extract_result = $crawler->filter('input#_token')->extract(array('value'));
        $token = $extract_result[0];

        $formData = [
            '_token' => $token,
            'nom' => 'Boivin',
            'prenom' => 'Karel',
            'login' => 'karel.boivin',
            'droits' => array(100,99),
            'mail' => 'kboivin@mail.fr',
            'statut' => 'cbjncdk',
            'categorie' => 'dadczz',
            'service' => 'zedcscq',
            'arrivee' => '',
            'depart' => '',
            'postes' => '[]',
            'action' => 'add',
            'actif' => 1,
            'commentaires' => '',
            'last_login' => '',
            'heures_hebdo' => '',
            'heures_travail' => '',
            'sites' => [2, 4],
            'temps' => [
                0 => [0 => '09:00', 1 => '12:00', 2 => '13:00', 3 => '17:00'],
                1 => [0 => '09:00', 1 => '12:00', 2 => '13:00', 3 => '17:00'],
                2 => [0 => '09:00', 1 => '12:00', 2 => '13:00', 3 => '17:00'],
                3 => [0 => '09:00', 1 => '12:00', 2 => '13:00', 3 => '17:00'],
                4 => [0 => '09:00', 1 => '12:00', 2 => '13:00', 3 => '17:00'],
            ],
            'informations' => '',
            'recup' => '',
            'supprime' => '',
            'mailsResponsables' => '',
            'matricule' => '',
            'code_ics' => '',
            'url_ics' => '',
            'check_ics' => '',
            'check_hamac' => '',
            'conges_credit' => '',
            'conges_reliquat' => '',
            'conges_anticipation' => '',
            'comp_time' => '',
            'conges_annuel' => '',
            'managers' => '',
            'managed' => '',
        ];

        $this->client->request('POST', '/agent', $formData);
        $this->assertResponseStatusCodeSame(302);

        $info = $entityManager->getRepository(Agent::class)->findOneBy(array('nom' => 'Boivin'));
        $hours = [['09:00:00', '12:00:00', '13:00:00', '17:00:00'],['09:00:00', '12:00:00', '13:00:00', '17:00:00'],['09:00:00', '12:00:00', '13:00:00', '17:00:00'],['09:00:00', '12:00:00', '13:00:00', '17:00:00'],['09:00:00', '12:00:00', '13:00:00', '17:00:00']];

        $this->assertEquals($hours, $info->getWorkingHours(), 'Working hours');
    }

    public function testAddEDTSamedi1EmptyPost(): void
    {
        $entityManager = $this->entityManager;

        $configEDTSamedi = $this->config->findOneBy(['nom' => 'EDTSamedi']);
        $configPLHebdo = $this->config->findOneBy(['nom' => 'PlanningHebdo']);

        $configEDTSamedi->setValue('1');
        $configPLHebdo->setValue('0');

        $entityManager->persist($configEDTSamedi);
        $entityManager->persist($configPLHebdo);
        $entityManager->flush();

        $builder = new FixtureBuilder();
        $builder->delete(Agent::class);
        $agent = $builder->build(Agent::class, [
            'login' => 'jdupont', 'nom' => 'Dupont', 'prenom' => 'Jean',
            'mail' => 'jdupont@mail.fr', 'droits' => [4,21,99,100]
        ]);

        $this->logInAgent($agent, $agent->getACL());

        // Get CSRFToken
        $crawler = $this->client->request('GET', '/agent/add');
        $extract_result = $crawler->filter('input#_token')->extract(array('value'));
        $token = $extract_result[0];

        $formData = [
            '_token' => $token,
            'nom' => 'Boivin',
            'prenom' => 'Karel',
            'login' => 'karel.boivin',
            'droits' => array(100,99),
            'mail' => 'kboivin@mail.fr',
            'statut' => 'cbjncdk',
            'categorie' => 'dadczz',
            'service' => 'zedcscq',
            'arrivee' => '',
            'depart' => '',
            'postes' => '[]',
            'action' => 'add',
            'actif' => 1,
            'commentaires' => '',
            'last_login' => '',
            'heures_hebdo' => '',
            'heures_travail' => '',
            'sites' => [2, 4],
            'temps' => [
                0 => [0 => '09:00', 1 => '12:00', 2 => '13:00', 3 => '17:00'],
                1 => [0 => '09:00', 1 => '12:00', 2 => '13:00', 3 => '17:00'],
                2 => [0 => '09:00', 1 => '12:00', 2 => '13:00', 3 => '17:00'],
                3 => [0 => '09:00', 1 => '12:00', 2 => '13:00', 3 => '17:00'],
                4 => [0 => '09:00', 1 => '12:00', 2 => '13:00', 3 => '17:00'],
            ],
            'informations' => '',
            'recup' => '',
            'supprime' => '',
            'mailsResponsables' => '',
            'matricule' => '',
            'code_ics' => '',
            'url_ics' => '',
            'check_ics' => '',
            'check_hamac' => '',
            'conges_credit' => '',
            'conges_reliquat' => '',
            'conges_anticipation' => '',
            'comp_time' => '',
            'conges_annuel' => '',
            'managers' => '',
            'managed' => '',
        ];

        $this->client->request('POST', '/agent', $formData);
        $this->assertResponseStatusCodeSame(302);

        $hours = [['09:00:00', '12:00:00', '13:00:00', '17:00:00'],['09:00:00', '12:00:00', '13:00:00', '17:00:00'],['09:00:00', '12:00:00', '13:00:00', '17:00:00'],['09:00:00', '12:00:00', '13:00:00', '17:00:00'],['09:00:00', '12:00:00', '13:00:00', '17:00:00']];

        $info = $entityManager->getRepository(Agent::class)->findOneBy(array('nom' => 'Boivin'));
        $id = $info->getId();

        $this->assertEquals($hours, $info->getWorkingHours(), 'Working hours');

        $saturdays = $entityManager->getRepository(SaturdayWorkingHours::class)->findBy(['perso_id' => $id]);
        $this->assertEmpty($saturdays, 'EDTSamedi empty');
    }


    public function testAddEDTSamedi1NotEmptyPost(): void
    {
        $entityManager = $this->entityManager;

        $configEDTSamedi = $this->config->findOneBy(['nom' => 'EDTSamedi']);
        $configPLHebdo = $this->config->findOneBy(['nom' => 'PlanningHebdo']);

        $configEDTSamedi->setValue('1');
        $configPLHebdo->setValue('0');

        $entityManager->persist($configEDTSamedi);
        $entityManager->persist($configPLHebdo);
        $entityManager->flush();

        $builder = new FixtureBuilder();
        $builder->delete(Agent::class);
        $agent = $builder->build(Agent::class, [
            'login' => 'jdupont', 'nom' => 'Dupont', 'prenom' => 'Jean',
            'mail' => 'jdupont@mail.fr', 'droits' => [4,21,99,100]
        ]);

        $this->logInAgent($agent, $agent->getACL());

        // Get CSRFToken
        $crawler = $this->client->request('GET', '/agent/add');
        $extract_result = $crawler->filter('input#_token')->extract(array('value'));
        $token = $extract_result[0];

        $formData = [
            '_token' => $token,
            'nom' => 'Boivin',
            'prenom' => 'Karel',
            'login' => 'karel.boivin',
            'droits' => array(100,99),
            'mail' => 'kboivin@mail.fr',
            'statut' => 'cbjncdk',
            'categorie' => 'dadczz',
            'service' => 'zedcscq',
            'arrivee' => '',
            'depart' => '',
            'postes' => '[]',
            'action' => 'add',
            'actif' => 1,
            'commentaires' => '',
            'last_login' => '',
            'heures_hebdo' => '',
            'heures_travail' => '',
            'sites' => [2, 4],
            'temps' => [
                0 => [0 => '09:00', 1 => '12:00', 2 => '13:00', 3 => '17:00'],
                1 => [0 => '09:00', 1 => '12:00', 2 => '13:00', 3 => '17:00'],
                2 => [0 => '09:00', 1 => '12:00', 2 => '13:00', 3 => '17:00'],
                3 => [0 => '09:00', 1 => '12:00', 2 => '13:00', 3 => '17:00'],
                4 => [0 => '09:00', 1 => '12:00', 2 => '13:00', 3 => '17:00'],
            ],
            'EDTSamedi' => [(new DateTimeImmutable('next monday'))->format('Y-m-d')],
            'informations' => '',
            'recup' => '',
            'supprime' => '',
            'mailsResponsables' => '',
            'matricule' => '',
            'code_ics' => '',
            'url_ics' => '',
            'check_ics' => '',
            'check_hamac' => '',
            'conges_credit' => '',
            'conges_reliquat' => '',
            'conges_anticipation' => '',
            'comp_time' => '',
            'conges_annuel' => '',
            'managers' => '',
            'managed' => '',
        ];

        $this->client->request('POST', '/agent', $formData);
        $this->assertResponseStatusCodeSame(302);

        $hours = [['09:00:00', '12:00:00', '13:00:00', '17:00:00'],['09:00:00', '12:00:00', '13:00:00', '17:00:00'],['09:00:00', '12:00:00', '13:00:00', '17:00:00'],['09:00:00', '12:00:00', '13:00:00', '17:00:00'],['09:00:00', '12:00:00', '13:00:00', '17:00:00']];

        $info = $entityManager->getRepository(Agent::class)->findOneBy(array('nom' => 'Boivin'));
        $id = $info->getId();

        $this->assertEquals($hours, $info->getWorkingHours(), 'Working hours');

        $saturdays = $entityManager->getRepository(SaturdayWorkingHours::class)->findOneBy(['perso_id' => $id, 'semaine' => new DateTimeImmutable('next monday')]);
        $this->assertNotEmpty($saturdays, 'EDTSamedi not empty');
    }

}
