<?php

use App\Entity\Agent;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\PhpBridgeSessionStorage;
use Tests\PLBWebTestCase;

/**
 * Requests without session (src/EventListener/LoginListener.php):
 * AJAX requests get a 401 response, the other requests are redirected to the login page.
 */
class LoginListenerTest extends PLBWebTestCase
{
    protected function tearDown(): void
    {
        // Stored URL as set by the requests of the test client
        $this->config->setParam('URL', 'http://localhost');

        parent::tearDown();
    }

    public function testRequestWithoutSessionIsRedirectedToLoginPage(): void
    {
        $this->client->request('GET', '/agent');

        $response = $this->client->getResponse();
        $this->assertEquals(302, $response->getStatusCode(), 'Requests without session are redirected');
        $this->assertMatchesRegularExpression('/\/login\?redirURL=agent$/', $response->headers->get('Location'));
    }

    public function testRedirectionUsesTheUrlOfTheRequest(): void
    {
        // The URL stored in the database (used for the links sent by email) is another address
        // and is not updated by UrlListener: the URL of the request has already been checked
        // in this session (php_bridge storage, see config/packages/routing.yaml)
        $this->config->setParam('URL', 'http://other.example.org');
        (new Session(new PhpBridgeSessionStorage()))->set('checkedUrl', 'http://localhost');

        $this->client->request('GET', '/agent');

        $this->assertSame('http://localhost/login?redirURL=agent', $this->client->getResponse()->headers->get('Location'), 'Redirection to the address used by the browser');
    }

    public function testAjaxGetRequestWithoutSessionGets401(): void
    {
        $this->client->xmlHttpRequest('GET', '/agent/update-list', ['deleted' => 'no']);

        $response = $this->client->getResponse();
        $this->assertEquals(401, $response->getStatusCode(), 'AJAX GET requests without session get a 401 response');
        $this->assertFalse($response->headers->has('Location'), 'AJAX requests are not redirected');
        $this->assertEmpty($response->getContent(), 'The login page is not returned');
    }

    public function testAjaxPostRequestWithoutSessionGets401(): void
    {
        $this->client->xmlHttpRequest('POST', '/ajax/check-planning', ['perso_ids' => '[]', 'start' => '2026-01-01', 'end' => '2026-01-02']);

        $response = $this->client->getResponse();
        $this->assertEquals(401, $response->getStatusCode(), 'AJAX POST requests without session get a 401 response');
        $this->assertEmpty($response->getContent(), 'The login page is not returned');
    }

    public function testAjaxRequestOnPublicRouteIsNotRejected(): void
    {
        $this->client->xmlHttpRequest('GET', '/legal-notices');

        $this->assertEquals(200, $this->client->getResponse()->getStatusCode(), 'Public routes stay available for AJAX requests without session');
    }

    public function testAjaxRequestWithSessionIsProcessed(): void
    {
        // Logins are unique: remove the agents of the previous tests
        $this->builder->delete(Agent::class);
        $agent = $this->builder->build(Agent::class, ['login' => 'llistener']);
        $this->logInAgent($agent, [99, 100]);

        $this->client->xmlHttpRequest('GET', '/agent/update-list', ['deleted' => 'no']);

        $response = $this->client->getResponse();
        $this->assertEquals(200, $response->getStatusCode(), 'AJAX requests with session are processed');
        $this->assertJson($response->getContent(), 'agent/update-list returns JSON');
    }
}
