<?php

use App\Entity\Agent;
use Tests\PLBWebTestCase;

/**
 * modelform: form to import a model in the planning, loaded with AJAX
 * and returned in JSON ({"html": "..."}). Requires the right 300 + site.
 */
class PlanningControllerModelFormTest extends PLBWebTestCase
{
    private function request(array $rights): void
    {
        // Logins are unique: remove the agents of the previous tests
        $this->builder->delete(Agent::class);
        $agent = $this->builder->build(Agent::class, ['login' => 'modelform']);
        $this->logInAgent($agent, $rights);

        $this->client->xmlHttpRequest('GET', '/modelform', ['date' => '2027-01-25', 'site' => 1, 'CSRFToken' => '']);
    }

    public function testModelForm(): void
    {
        $this->request([99, 100, 301]);

        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('Content-Type', 'application/json');

        $crawler = $this->jsonHtmlCrawler();
        $this->assertCount(1, $crawler->filter('form#import-model-form'), 'The form is returned in JSON');
        $this->assertSame('2027-01-25', $crawler->filter('input[name="date"]')->attr('value'));
    }

    public function testModelFormWithoutRight(): void
    {
        $this->request([99, 100]);

        $this->assertResponseStatusCodeSame(403);
        $this->assertStringNotContainsString('<', $this->client->getResponse()->getContent(), 'A plain text message, not an HTML page');
    }
}
