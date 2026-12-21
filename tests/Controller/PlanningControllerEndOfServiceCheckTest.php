<?php

use App\Entity\Agent;
use Tests\PLBWebTestCase;

/**
 * planning/end-of-service/check: tells whether a category A agent is at work at the end of
 * the service. Returned as a JSON boolean, read with dataType "json" (public/js/planning.js).
 */
class PlanningControllerEndOfServiceCheckTest extends PLBWebTestCase
{
    public function testEndOfServiceCheckReturnsJsonBoolean(): void
    {
        // Logins are unique: remove the agents of the previous tests
        $this->builder->delete(Agent::class);
        $agent = $this->builder->build(Agent::class, ['login' => 'endofservice']);
        $this->logInAgent($agent, [99, 100]);

        $this->client->xmlHttpRequest('GET', '/planning/end-of-service/check', ['date' => '2027-01-25', 'site' => 1]);

        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('Content-Type', 'application/json');
        $this->assertIsBool(json_decode($this->client->getResponse()->getContent()), 'A JSON boolean');
    }
}
