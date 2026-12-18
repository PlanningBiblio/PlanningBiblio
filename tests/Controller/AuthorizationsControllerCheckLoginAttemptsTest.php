<?php

use App\Entity\IPBlocker;
use Symfony\Component\HttpFoundation\Request;
use Tests\PLBWebTestCase;

/**
 * IP blocker: the IP address of the client is blocked after IPBlocker-Attempts failed logins.
 * Behind a trusted reverse proxy, the IP address of the client is read from X-Forwarded-For.
 */
class AuthorizationsControllerCheckLoginAttemptsTest extends PLBWebTestCase
{
    private $attempts;

    protected function setUp(): void
    {
        parent::setUp();

        $this->builder->delete(IPBlocker::class);

        $this->attempts = $this->config->getValue('IPBlocker-Attempts');
        $this->config->setParam('IPBlocker-Attempts', 3);
    }

    protected function tearDown(): void
    {
        // No trusted proxy by default (TRUSTED_PROXIES is not set for the tests)
        Request::setTrustedProxies([], Request::HEADER_X_FORWARDED_TRAEFIK);

        $this->config->setParam('IPBlocker-Attempts', $this->attempts);

        parent::tearDown();
    }

    /**
     * Login page status code for the given client
     */
    private function loginPageStatus(array $server): int
    {
        $this->client->request('GET', '/login', [], [], $server);

        return $this->client->getResponse()->getStatusCode();
    }

    public function testCheckLoginAttempts(): void
    {
        $client = ['REMOTE_ADDR' => '11.11.11.11'];

        for ($i = 1; $i <= 3; $i++) {
            loginFailed('ben', $this->CSRFToken, '11.11.11.11');
            $this->assertEquals(200, $this->loginPageStatus($client), "Failed attempt $i doesn't block the IP");
        }

        loginFailed('ben', $this->CSRFToken, '11.11.11.11');
        $this->assertEquals(403, $this->loginPageStatus($client), 'Fourth failed attempt blocks the IP');
        $this->assertEquals(200, $this->loginPageStatus(['REMOTE_ADDR' => '22.22.22.22']), 'Other IP addresses are not blocked');
    }

    public function testFailedLoginsAreLoggedWithTheClientIp(): void
    {
        // As the kernel does with TRUSTED_PROXIES=127.0.0.1 (config/packages/framework.yaml)
        Request::setTrustedProxies(['127.0.0.1'], Request::HEADER_X_FORWARDED_TRAEFIK);

        $this->client->request('POST', '/login', ['login' => 'unknown', 'password' => 'wrong'], [], [
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_X_FORWARDED_FOR' => '11.11.11.11',
        ]);

        $logged = $this->entityManager->getRepository(IPBlocker::class)->findOneBy(['login' => 'unknown']);

        $this->assertNotNull($logged, 'The failed login is logged');
        $this->assertSame('11.11.11.11', $logged->getIp(), 'The IP address of the client is logged, not the one of the proxy');
    }

    public function testBlockedClientBehindTrustedProxy(): void
    {
        // As the kernel does with TRUSTED_PROXIES=127.0.0.1 (config/packages/framework.yaml)
        Request::setTrustedProxies(['127.0.0.1'], Request::HEADER_X_FORWARDED_TRAEFIK);

        for ($i = 1; $i <= 4; $i++) {
            loginFailed('ben', $this->CSRFToken, '11.11.11.11');
        }

        $blocked = ['REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_FORWARDED_FOR' => '11.11.11.11'];
        $other = ['REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_FORWARDED_FOR' => '22.22.22.22'];

        $this->assertEquals(403, $this->loginPageStatus($blocked), 'The blocked client is blocked behind the proxy');
        $this->assertEquals(200, $this->loginPageStatus($other), 'The other clients of the proxy are not blocked');
    }
}
