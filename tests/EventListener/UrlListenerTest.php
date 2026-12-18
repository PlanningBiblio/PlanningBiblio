<?php

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\PhpBridgeSessionStorage;
use Tests\PLBWebTestCase;

/**
 * URL of the application stored in the database (src/EventListener/UrlListener.php),
 * used for the links sent by email and by the commands.
 * The test client sends the requests to http://localhost from 127.0.0.1.
 */
class UrlListenerTest extends PLBWebTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // The URL is checked once per session. The PHP session (php_bridge storage)
        // is shared by all the tests: start each test with a URL not checked yet.
        $this->session()->remove('checkedUrl');
    }

    protected function tearDown(): void
    {
        // No trusted proxy by default (TRUSTED_PROXIES is not set for the tests)
        Request::setTrustedProxies([], Request::HEADER_X_FORWARDED_TRAEFIK);

        // Stored URL as set by the requests of the test client
        $this->config->setParam('URL', 'http://localhost');

        parent::tearDown();
    }

    /**
     * Session used by the application (php_bridge storage, see config/packages/routing.yaml)
     */
    private function session(): Session
    {
        return new Session(new PhpBridgeSessionStorage());
    }

    /**
     * Returns the URL stored in the database
     */
    private function storedUrl(): string
    {
        $param = $this->config->findOneBy(['nom' => 'URL']);
        $this->entityManager->refresh($param);

        return $param->getValue();
    }

    public function testUrlIsStored(): void
    {
        $this->config->setParam('URL', 'http://old.example.org');

        $this->client->request('GET', '/login');

        $this->assertSame('http://localhost', $this->storedUrl(), 'The URL of the request is stored');
        $this->assertSame('http://localhost', $this->session()->get('checkedUrl'), 'The checked URL is kept in the session');
    }

    public function testForwardedHeadersFromUntrustedClientAreIgnored(): void
    {
        $this->config->setParam('URL', 'http://old.example.org');

        $this->client->request('GET', '/login', [], [], [
            'HTTP_X_FORWARDED_HOST' => 'evil.example.com',
            'HTTP_X_FORWARDED_PROTO' => 'https',
        ]);

        $this->assertSame('http://localhost', $this->storedUrl(), 'X-Forwarded headers from a client which is not a trusted proxy are ignored');
    }

    public function testForwardedHeadersFromTrustedProxyAreUsed(): void
    {
        $this->config->setParam('URL', 'http://old.example.org');

        // As the kernel does with TRUSTED_PROXIES=127.0.0.1 (config/packages/framework.yaml)
        Request::setTrustedProxies(['127.0.0.1'], Request::HEADER_X_FORWARDED_TRAEFIK);

        $this->client->request('GET', '/login', [], [], [
            'HTTP_X_FORWARDED_HOST' => 'planno.example.org',
            'HTTP_X_FORWARDED_PROTO' => 'https',
            'HTTP_X_FORWARDED_PORT' => '443',
        ]);

        $this->assertSame('https://planno.example.org', $this->storedUrl(), 'X-Forwarded headers from a trusted proxy are used');
    }

    public function testDatabaseIsNotUpdatedWhenUrlHasNotChanged(): void
    {
        // First request of the session: the URL is checked and stored
        $this->client->request('GET', '/login');
        $this->assertSame('http://localhost', $this->storedUrl(), 'The URL is stored at the first request');

        // The database gets another value: the next requests of the session
        // with the same URL must neither read nor update it
        $this->config->setParam('URL', 'http://database.example.org');

        $this->client->request('GET', '/login');

        $this->assertSame('http://database.example.org', $this->storedUrl(), 'The database is not updated when the URL has not changed');
    }

    public function testDatabaseIsUpdatedWhenUrlChangesDuringTheSession(): void
    {
        $this->client->request('GET', '/login');
        $this->assertSame('http://localhost', $this->storedUrl(), 'The URL is stored at the first request');

        // Same session, other address
        $this->client->request('GET', 'http://planno.example.org/login');

        $this->assertSame('http://planno.example.org', $this->storedUrl(), 'The database is updated when the URL changes');
    }
}
