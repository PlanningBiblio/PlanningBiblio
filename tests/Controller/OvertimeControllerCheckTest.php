<?php

use App\Entity\Agent;
use App\Entity\OverTime;
use Tests\PLBWebTestCase;

/**
 * overtime/check: tells whether an overtime request already exists for an agent at a date
 * (setting Recup-Uneparjour). The date is sent as dd/mm/yyyy by the form.
 */
class OvertimeControllerCheckTest extends PLBWebTestCase
{
    private $agent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->builder->delete(OverTime::class);
        // Logins are unique: remove the agents of the previous tests
        $this->builder->delete(Agent::class);
        $this->agent = $this->builder->build(Agent::class, ['login' => 'overtimecheck']);
        $this->logInAgent($this->agent, [99, 100]);

        $this->builder->build(OverTime::class, [
            'perso_id' => $this->agent->getId(),
            'date' => new \DateTime('2027-01-25'),
            'date2' => new \DateTime('2027-01-30'),
        ]);
    }

    private function check(array $query): array
    {
        $this->client->xmlHttpRequest('GET', '/overtime/check', $query);

        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('Content-Type', 'application/json');

        return json_decode($this->client->getResponse()->getContent(), true);
    }

    public function testRequestExists(): void
    {
        $id = $this->agent->getId();

        $this->assertSame(['exists' => true], $this->check(['date' => '25/01/2027', 'perso_id' => $id]), 'Request on the first date');
        $this->assertSame(['exists' => true], $this->check(['date' => '30/01/2027', 'perso_id' => $id]), 'Request on the second date');
    }

    public function testNoRequest(): void
    {
        $this->assertSame(['exists' => false], $this->check(['date' => '26/01/2027', 'perso_id' => $this->agent->getId()]), 'No request at this date');
        $this->assertSame(['exists' => false], $this->check(['date' => '25/01/2027', 'perso_id' => $this->agent->getId() + 1]), 'No request for another agent');
    }

    public function testLoggedInAgentByDefault(): void
    {
        $this->assertSame(['exists' => true], $this->check(['date' => '25/01/2027']), 'Without perso_id, the logged in agent is used');
        $this->assertSame(['exists' => true], $this->check(['date' => '25/01/2027', 'perso_id' => '']), 'With an empty perso_id, the logged in agent is used');
    }
}
