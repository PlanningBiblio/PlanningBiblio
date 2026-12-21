<?php

namespace Tests;

use App\Entity\Config;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverSelect;
use Symfony\Component\BrowserKit\Cookie;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Panther\PantherTestCase;

class PLBWebTestCase extends PantherTestCase
{
    protected $builder;
    protected $client;
    protected $config;
    protected $CSRFToken;
    protected $entityManager;
    protected $token;

    /**
     * The addConfig function allows you to test additional parameters that are usually found in the custom_options.php file
     */
    protected function addConfig($name, $value): void
    {
        $c = new Config();
        $c->setName($name);
        $c->setValue($value);
        $this->entityManager->persist($c);
    }

    protected function setUp(): void
    {
        global $entityManager;

        $CSRFToken = '00000';

        $this->client = static::createClient();
        $this->CSRFToken = $CSRFToken;
        $this->builder = new FixtureBuilder();
        $this->entityManager = $entityManager;
        $this->config = $entityManager->getRepository(Config::class);

        $_SESSION['oups']['Auth-Mode'] = 'SQL';
        $_SESSION['login_id'] = 1;
        $_SESSION['oups']['CSRFToken'] = $CSRFToken;
        $GLOBALS['CSRFSession'] = $CSRFToken;
    }

    protected function logInAgent($agent, $rights = array(99, 100)) {
        // The session id can only be set while no output has been sent (session_id()).
        // Report where the output comes from, instead of the PHP warning.
        if (headers_sent($file, $line)) {
            $this->fail(sprintf('Output already sent in %s on line %d: the session cannot be set. Output through PHP (print, echo) must be avoided during the tests: see phpunit.xml.dist.', $file, $line));
        }

        $_SESSION['login_id'] = $agent->getId();
        $_SESSION['login_nom'] = $agent->getLastname();
        $_SESSION['login_prenom'] = $agent->getFirstname();

        $agent->setACL($rights);

        global $entityManager;
        $entityManager->persist($agent);
        $entityManager->flush();

        $GLOBALS['droits'] = $rights;
        $crawler = $this->client->request('GET', '/login');
        $session = $this->client->getRequest()->getSession();
        $session->set('loginId', $agent->getId());
        $session->save();
    
        $cookie = new Cookie($session->getName(), $session->getId());
        $this->client->getCookieJar()->set($cookie);
    }

    /**
     * Crawler on the HTML fragment returned in JSON ({"html": "..."}) by the last request
     * (see BaseController::outputJson())
     */
    protected function jsonHtmlCrawler($client = null): Crawler
    {
        $client = $client ?? $this->client;
        $content = json_decode($client->getResponse()->getContent(), true);

        return new Crawler($content['html'], 'http://localhost/');
    }

    protected function setUpPantherClient()
    {
        $this->client = static::createPantherClient(
            array(
                '--no-sandbox',
                '--disable-dev-shm-usage',
                '--headless'
            )
        );
    }

    protected function login($agent)
    {
        $this->logout();
        global $entityManager;

        $password = password_hash("MyPass", PASSWORD_BCRYPT);
        $agent->setPassword($password);
        $entityManager->persist($agent);
        $entityManager->flush();

        $crawler = $this->client->request('GET', '/login');

        $form = $crawler->selectButton('Valider')->form();
        $form['login'] = $agent->getLogin();
        $form['password'] = 'MyPass';

        $crawler = $this->client->submit($form);

        $this->client->waitForVisibility('html');
    }

    protected function logout()
    {
        $this->client->request('GET', '/logout');
    }

    protected function jqueryAjaxFinished(): callable
    {
        return static function ($driver): bool {
            return $driver->executeScript('return $.active === 0;');
        };
    }

    protected function getSelect($id = null): \Facebook\WebDriver\WebDriverSelect
    {
        $driver = $this->client->getWebDriver();

        $select = new WebDriverSelect($driver->findElement(WebDriverBy::id($id)));

        return $select;
    }

    /**
     * @return mixed[]
     */
    protected function getSelectValues($id = null): array
    {
        $select = $this->getSelect($id);
        $options = array();

        foreach ($select->getOptions() as $option) {
            $options[] = $option->getAttribute('value');
        }

        return $options;
    }

    /**
     * @return mixed[]
     */
    protected function getElementsText($selector = null): array
    {
        $driver = $this->client->getWebDriver();

        $elements = $driver->findElements(WebDriverBy::cssSelector('ul#perso_ul1 li'));
        $values = array();

        foreach ($elements as $element) {
            $values[] = $element->getText();
        }

        return $values;
    }
}
