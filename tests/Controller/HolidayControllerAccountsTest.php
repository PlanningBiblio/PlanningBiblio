<?php

use App\Entity\Agent;
use Tests\PLBWebTestCase;

/**
 * Holiday credits page (/holiday/accounts, HolidayController::account).
 */
class HolidayControllerAccountsTest extends PLBWebTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->builder->delete(Agent::class);

        $this->config->setParam('Conges-Enable', 1);
        $this->config->setParam('Multisites-nombre', 1);
    }

    public function testAccountsPageTitleAndCredits(): void
    {
        // Holiday administrator of site 1 (right 401): manages the credits of the agents
        $admin = $this->builder->build(Agent::class, [
            'login' => 'holidayadmin', 'nom' => 'Admin', 'prenom' => 'Holiday',
            'sites' => ['1'], 'supprime' => 0, 'actif' => 'Actif',
        ]);

        $this->logInAgent($admin, [401, 99, 100]);

        $crawler = $this->client->request('GET', '/holiday/accounts');

        $this->assertResponseIsSuccessful();

        // 'title' => 'Holiday credits': <h1> and <title> of the page (base.html.twig), translated
        $this->assertSelectorTextContains('h1', 'Crédits de congés');
        $this->assertSame('Crédits de congés - Planno', trim($crawler->filter('title')->text()));
    }

    public function testAccountsPageWhenHolidaysAreDisabled(): void
    {
        $this->config->setParam('Conges-Enable', 0);

        $admin = $this->builder->build(Agent::class, [
            'login' => 'holidayadmin', 'nom' => 'Admin', 'prenom' => 'Holiday',
            'sites' => ['1'], 'supprime' => 0, 'actif' => 'Actif',
        ]);
        $this->logInAgent($admin, [401, 99, 100]);

        $this->client->request('GET', '/holiday/accounts');

        $this->assertResponseRedirects('/access-denied');
    }
}
