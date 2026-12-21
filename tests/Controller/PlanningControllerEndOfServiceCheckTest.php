<?php

use App\Entity\Agent;
use App\Entity\PlanningPosition;
use App\Entity\PlanningPositionHours;
use App\Entity\PlanningPositionTabAffectation;
use App\Entity\SelectStatus;
use Tests\PLBWebTestCase;

/**
 * planning/end-of-service/check: tells whether a category A agent is at work at the end of
 * the service. Returned as a JSON boolean, read with dataType "json" (public/js/planning.js).
 *
 * The check is called by the planning page only when a framework table is displayed:
 * a table is assigned to the date and site, with its hours (as in ClassPlanningEndOfServiceTest,
 * which tests the business logic).
 */
class PlanningControllerEndOfServiceCheckTest extends PLBWebTestCase
{
    private const TABLE = 99;
    private const SITE = 1;

    private $agent;
    private $entities = [];

    protected function setUp(): void
    {
        parent::setUp();

        $today = new \DateTime();

        $selectStatus = new SelectStatus();
        $selectStatus->setValue('Catégorie A');
        $selectStatus->setCategory(1);
        $this->persist($selectStatus);

        // Logins are unique: remove the agents of the previous tests
        $this->builder->delete(Agent::class);
        $this->agent = $this->builder->build(Agent::class, ['login' => 'endofservice', 'statut' => 'Catégorie A']);
        $this->logInAgent($this->agent, [99, 100]);

        $affectations = $this->entityManager->getRepository(PlanningPositionTabAffectation::class)
            ->findBy(['date' => $today, 'site' => self::SITE]);
        foreach ($affectations as $affectation) {
            $this->entityManager->remove($affectation);
        }
        $this->entityManager->flush();

        $affectation = new PlanningPositionTabAffectation();
        $affectation->setDate($today);
        $affectation->setTable(self::TABLE);
        $affectation->setSite(self::SITE);
        $this->persist($affectation);

        $hours = new PlanningPositionHours();
        $hours->setStart(\DateTime::createFromFormat('H:i', '16:00'));
        $hours->setEnd(\DateTime::createFromFormat('H:i', '17:00'));
        $hours->setTable(0);
        $hours->setNumber(self::TABLE);
        $this->persist($hours);
    }

    protected function tearDown(): void
    {
        foreach (array_reverse($this->entities) as $entity) {
            $this->entityManager->remove($entity);
        }
        $this->entityManager->flush();

        parent::tearDown();
    }

    private function persist(object $entity): void
    {
        $this->entityManager->persist($entity);
        $this->entityManager->flush();
        $this->entities[] = $entity;
    }

    /**
     * Requests the check and returns the decoded JSON response
     */
    private function check()
    {
        $this->client->xmlHttpRequest('GET', '/planning/end-of-service/check', [
            'date' => (new \DateTime())->format('Y-m-d'),
            'site' => self::SITE,
        ]);

        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('Content-Type', 'application/json');

        return json_decode($this->client->getResponse()->getContent());
    }

    public function testCategoryAAgentAtEndOfService(): void
    {
        $position = new PlanningPosition();
        $position->setUser($this->agent->getId());
        $position->setDate(new \DateTime());
        $position->setStart(\DateTime::createFromFormat('H:i', '16:00'));
        $position->setEnd(\DateTime::createFromFormat('H:i', '17:00'));
        $position->setPosition(0);
        $position->setSite(self::SITE);
        $this->persist($position);

        $this->assertTrue($this->check(), 'JSON true: a category A agent is at work at the end of the service');
    }

    public function testNoCategoryAAgentAtEndOfService(): void
    {
        $this->assertFalse($this->check(), 'JSON false: nobody is at work at the end of the service');
    }
}
