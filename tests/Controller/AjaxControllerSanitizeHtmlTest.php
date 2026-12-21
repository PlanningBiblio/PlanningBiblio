<?php

use App\Entity\Agent;
use Tests\PLBWebTestCase;

/**
 * ajax/sanitize-html: returns the sanitized text as a JSON string
 */
class AjaxControllerSanitizeHtmlTest extends PLBWebTestCase
{
    public function testSanitizeHtml(): void
    {
        // Logins are unique: remove the agents of the previous tests
        $this->builder->delete(Agent::class);
        $agent = $this->builder->build(Agent::class, ['login' => 'sanitizehtml']);
        $this->logInAgent($agent, [99, 100]);

        $this->client->xmlHttpRequest('POST', '/ajax/sanitize-html', ['text' => '<b>Model</b><script>alert(1)</script>']);

        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('Content-Type', 'application/json');

        $result = json_decode($this->client->getResponse()->getContent());

        $this->assertIsString($result, 'The sanitized text is a JSON string');
        $this->assertStringContainsString('<b>Model</b>', $result, 'Safe elements are kept');
        $this->assertStringNotContainsString('script', $result, 'Unsafe elements are removed');
    }
}
