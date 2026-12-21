<?php

use App\Entity\Agent;
use Tests\PLBWebTestCase;

/**
 * AJAX checks of the agent form and of the password change form, answered in JSON:
 * ajax/check-password, ajax/is-current-password, agent/check_login
 */
class AgentControllerAjaxChecksTest extends PLBWebTestCase
{
    private $agent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->builder->delete(Agent::class);
        $this->agent = $this->builder->build(Agent::class, [
            'login' => 'ajaxchecks',
            'password' => password_hash('Password_1', PASSWORD_BCRYPT),
        ]);
        $this->logInAgent($this->agent, [21, 99, 100]);
    }

    /**
     * Sends the AJAX request and returns the decoded JSON response
     */
    private function json(string $method, string $uri, array $parameters = [])
    {
        $this->client->xmlHttpRequest($method, $uri, $parameters);

        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('Content-Type', 'application/json');

        return json_decode($this->client->getResponse()->getContent());
    }

    public function testCheckPassword(): void
    {
        $this->assertTrue($this->json('GET', '/ajax/check-password', ['password' => 'Password_changed2']), 'Complex password');
        $this->assertFalse($this->json('GET', '/ajax/check-password', ['password' => 'a']), 'Weak password');
    }

    public function testIsCurrentPassword(): void
    {
        $this->assertTrue($this->json('GET', '/ajax/is-current-password', ['password' => 'Password_1']), 'Current password');
        $this->assertFalse($this->json('GET', '/ajax/is-current-password', ['password' => 'Wrong_password1']), 'Wrong password');
    }

    public function testCheckLoginAvailable(): void
    {
        $this->assertSame('ok', $this->json('GET', '/agent/check_login', ['login' => 'available', 'id' => '']), 'Login available for a new agent');
        $this->assertSame('ok', $this->json('GET', '/agent/check_login', ['login' => 'ajaxchecks', 'id' => $this->agent->getId()]), 'Own login of an existing agent');
    }

    public function testCheckLoginDuplicate(): void
    {
        $other = $this->builder->build(Agent::class, ['login' => 'other']);

        $this->client->xmlHttpRequest('GET', '/agent/check_login', ['login' => 'ajaxchecks', 'id' => $other->getId()]);
        $this->assertResponseStatusCodeSame(400);
        $this->assertSame('duplicate', $this->client->getResponse()->getContent(), 'Login of another agent');

        // New agent: no agent id (the agent was not found and caused an error 500)
        $this->client->xmlHttpRequest('GET', '/agent/check_login', ['login' => 'ajaxchecks', 'id' => '']);
        $this->assertResponseStatusCodeSame(400);
        $this->assertSame('duplicate', $this->client->getResponse()->getContent(), 'Existing login for a new agent');
    }

    public function testCheckLoginInvalid(): void
    {
        $this->client->xmlHttpRequest('GET', '/agent/check_login', ['login' => '', 'id' => '']);

        $this->assertResponseStatusCodeSame(400);
        $this->assertSame('invalid', $this->client->getResponse()->getContent(), 'Empty login');
    }
}
