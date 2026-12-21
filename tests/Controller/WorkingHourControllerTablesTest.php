<?php

use App\Entity\Agent;
use Tests\PLBWebTestCase;

/**
 * ajax/workinghour-tables: tables of the working hours form, loaded with AJAX
 * when the number of weeks changes, and returned in JSON ({"html": "..."})
 */
class WorkingHourControllerTablesTest extends PLBWebTestCase
{
    private $agent;

    protected function setUp(): void
    {
        parent::setUp();

        // Logins are unique: remove the agents of the previous tests
        $this->builder->delete(Agent::class);
        $this->agent = $this->builder->build(Agent::class, ['login' => 'workinghourtables']);
        $this->logInAgent($this->agent, [99, 100, 1101]);
    }

    public function testTables(): void
    {
        $this->client->xmlHttpRequest('GET', '/ajax/workinghour-tables', ['weeks' => 2, 'perso_id' => $this->agent->getId()]);

        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('Content-Type', 'application/json');

        $crawler = $this->jsonHtmlCrawler();
        $this->assertCount(2, $crawler->filter('table[id^="tableau"]'), 'One table per week, returned in JSON');
    }

    public function testWrongParameters(): void
    {
        $this->client->xmlHttpRequest('GET', '/ajax/workinghour-tables', ['weeks' => 2]);

        $this->assertResponseStatusCodeSame(400);
        $this->assertSame('Wrong parameters', $this->client->getResponse()->getContent());
    }
}
