<?php

use App\Entity\Agent;
use Tests\PLBWebTestCase;

/**
 * AJAX responses handling, in a browser:
 * - ajaxErrorMessage() (public/js/CJScript.js) never returns an HTML page;
 * - updateAgentsList() (public/js/script.js) reads the JSON response with dataType "json".
 * Page used: list of absences (/absence), loaded with an absence administrator.
 */
class AjaxErrorMessageTest extends PLBWebTestCase
{
    private $admin;
    private $deletedAgent;

    protected function setUp(): void
    {
        parent::setUp();

        // The admin gets the agents select (select#perso_id) with these parameters
        $this->config->setParam('Absences-notifications-agent-par-agent', 0);
        $this->config->setParam('Multisites-nombre', 1);

        // login() finds the agent by its login: no agent with the same login must remain from a previous run
        $this->builder->delete(Agent::class);

        $this->admin = $this->builder->build(Agent::class, [
            'login' => 'ajaxadmin',
            'droits' => [201, 501, 99, 100],
        ]);

        $this->deletedAgent = $this->builder->build(Agent::class, [
            'login' => 'ajaxdeleted',
            'supprime' => 1,
        ]);

        $this->setUpPantherClient();
        $this->login($this->admin);

        $this->client->request('GET', '/absence?perso_id=0');
        $this->client->getWebDriver()->wait()->until($this->jqueryAjaxFinished());
    }

    /**
     * Calls ajaxErrorMessage() with a jqXHR-like object
     */
    private function ajaxErrorMessage(int $status, string $responseText): string
    {
        return $this->client->executeScript(
            'return ajaxErrorMessage({status: arguments[0], statusText: "", responseText: arguments[1]});',
            [$status, $responseText]
        );
    }

    public function testAjaxErrorMessage(): void
    {
        $generic = 'Une erreur est survenue. Veuillez réessayer.';
        $unexpected = 'Réponse inattendue du serveur. Veuillez recharger la page.';
        $expired = 'Votre session a expiré. Veuillez recharger la page.';

        // Plain text messages returned by Planno are displayed
        $this->assertSame('CSRF token error', $this->ajaxErrorMessage(403, 'CSRF token error'), 'Plain text message kept');
        $this->assertSame('"used"', $this->ajaxErrorMessage(400, '  "used"  '), 'Plain text message kept and trimmed');

        // HTML pages are never displayed
        $this->assertSame($unexpected, $this->ajaxErrorMessage(500, '<!DOCTYPE html><html><body>Error</body></html>'), 'Error page not displayed');
        $this->assertSame($unexpected, $this->ajaxErrorMessage(200, "\n  <html lang=\"fr\"><body>Login</body></html>"), 'HTML page received with status 200 (parse error) not displayed');

        // Empty response (network error, timeout)
        $this->assertSame($generic, $this->ajaxErrorMessage(0, ''), 'Empty response');

        // 401: session expired (LoginListener) or authentication required by a proxy
        $this->assertSame($expired, $this->ajaxErrorMessage(401, ''), '401 without content');
        $this->assertSame($expired, $this->ajaxErrorMessage(401, '<!DOCTYPE html><html><body>Challenge</body></html>'), '401 with an HTML page');
    }

    public function testUpdateAgentsList(): void
    {
        $option = 'return document.querySelector("#perso_id option[value=\'" + arguments[0] + "\']") !== null;';
        $errors = 'return document.querySelectorAll(".alert-danger").length;';
        $deletedId = $this->deletedAgent->getId();

        $this->assertSelectorExists('select#perso_id', 'The admin gets the agents select');

        // With the deleted agents
        $this->client->executeScript('updateAgentsList({checked: true}, "perso_id");');
        $this->client->getWebDriver()->wait()->until($this->jqueryAjaxFinished());

        $this->assertSame(0, $this->client->executeScript($errors), 'No error displayed (deleted agents)');
        $this->assertTrue($this->client->executeScript($option, [$deletedId]), 'Deleted agent listed');
        $this->assertTrue($this->client->executeScript($option, [$this->admin->getId()]), 'Active agent listed');

        // Without the deleted agents
        $this->client->executeScript('updateAgentsList({checked: false}, "perso_id");');
        $this->client->getWebDriver()->wait()->until($this->jqueryAjaxFinished());

        $this->assertSame(0, $this->client->executeScript($errors), 'No error displayed (active agents)');
        $this->assertFalse($this->client->executeScript($option, [$deletedId]), 'Deleted agent not listed');
        $this->assertTrue($this->client->executeScript($option, [$this->admin->getId()]), 'Active agent listed');
    }
}
