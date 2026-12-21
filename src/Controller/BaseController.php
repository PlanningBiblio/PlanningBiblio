<?php

namespace App\Controller;

use App\Entity\Config;
use App\Planno\Notifier;
use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Psr\Log\LoggerInterface;

class BaseController extends AbstractController
{
    protected $entityManager;
    private $templateParams = [];
    protected $dispatcher;
    protected $config = [];
    protected $logger;
    protected $notifier;
    protected $permissions;
    protected $request;
    protected $translator;

    public function __construct(
        EntityManagerInterface $entityManager,
        LoggerInterface $logger,
        RequestStack $requestStack,
        TranslatorInterface $translator
    )
    {
        $this->request = $requestStack->getCurrentRequest();

        /*
         * TODO FIXME
         * In some unit tests, we do not get the same result depending on whether we use $this->entityManager = $GLOBALS['entityManager']; or $this->entityManager = $entityManager;
         * E.g.: in tests/Controller/AdminInfoControllerTest.php:30
         * AdminInfoControllerTest::testAdd is successful with $GLOBALS['entityManager'], but fails with $entityManager.
         * With $GLOBALS['entityManager'], dates are returned with the format YYYYMMDD, with $entityMananger, the dates are returned with the format YYYY-MM-DD
         *
         * 1) AdminInfoControllerTest::testAdd is successful with $GLOBALS['entityManager'], but fails with $entityManager.
         * debut is 20211005
         * Failed asserting that two strings are equal.
         * --- Expected
         * +++ Actual
         * @@ @@
         * -'20211005'
         * +'2021-10-05'
         *
         * NB: It is possible that the tests are poorly written.
         */
        // $this->entityManager = $entityManager;
        $this->entityManager = $GLOBALS['entityManager'];

        $this->templateParams = $GLOBALS['templates_params'];

        $this->dispatcher = $GLOBALS['dispatcher'];

        $this->logger = $logger;

        $this->permissions = $GLOBALS['droits'];

        /*
         * TODO FIXME
         * Some unit tests fail if we do not use  $url and $GLOBLAS['config']
         * The result return by Config::getAll may be incomplete
         */
        // $this->config = $entityManager->getRepository(Config::class)->getAll();
        $url = $this->entityManager->getRepository(Config::class)
            ->findOneBy(['nom' => 'URL'])
            ->getValue();

        $GLOBALS['config']['URL'] = $url;
        $this->config = $GLOBALS['config'];

        $this->translator = $translator;
    }

    public function setNotifier(Notifier $notifier): void {
        $this->notifier = $notifier;
    }

    protected function templateParams( array $params = array() )
    {
        if ( empty($params) ) {
            return $this->templateParams;
        }

        foreach ($params as $key => $value) {
            $this->templateParams[$key] = $value;
        }

        return $this;
    }

    protected function output($templateName)
    {
        return $this->render($templateName, $this->templateParams);
    }

    /**
     * Renders an HTML fragment for an AJAX request, in JSON: {"html": "..."}.
     * The request declares dataType "json": an HTML page returned instead of
     * the response (error page, page returned by a reverse proxy) then goes
     * to the error callback instead of being inserted into the page.
     */
    protected function outputJson(string $templateName): JsonResponse
    {
        return $this->json(['html' => $this->renderView($templateName, $this->templateParams)]);
    }

    protected function config($key, $value = null)
    {
        if ( !isset($key) ) {
            return null;
        }

        if ( isset($value) ) {
            $this->config[$key] = $value;
            return null;
        }

        if ( !isset($this->config[$key]) ) {
            return null;
        }

        return $this->config[$key];
    }

    /**
     * Initialize and return a DateTime object using:
     * - the query parameter named $queryName, or
     * - the session parameter named $sessionName if the query parameter is absent or empty.
     *
     * If both the query parameter and the session parameter are absent, empty
     * or invalid, the DateTime object is initialized with the method parameter
     * $when, which can be any string accepted by DateTime constructor
     * (default: "today")
     *
     * The query parameter and the session parameter must be in the format
     * specified in $format (default: "d/m/Y")
     *
     * The resulting date is then stored in the session parameter named
     * $sessionName using the format specified in $format
     */
    protected function initDate(string $queryName, string $sessionName, string $when = 'today', string $format = 'd/m/Y'): DateTime
    {
        $session = $this->request->getSession();

        if ($this->request->query->has($queryName)) {
            $date = $this->request->query->get($queryName) ?: $session->get($sessionName);
        } else {
            $date = $this->request->attributes->get($queryName) ?: $session->get($sessionName);
        }
        $reset = $this->request->attributes->get('reset') === 'reset';

        $dt = $date ? DateTime::createFromFormat($format, $date) : null;
        if (!$dt or $reset) {
            $dt = new DateTime($when);
        }

        $session->set($sessionName, $dt->format($format));

        return $dt;
    }

    protected function initArray(string $queryName, string $sessionName, array $default = []): array
    {
        $session = $this->request->getSession();

        $value = $this->request->query->all($queryName) ?: $session->get($sessionName, $default);
        $reset = $this->request->attributes->get('reset') === 'reset';
        $value = $reset ? $default : $value;

        $this->request->getSession()->set($sessionName, $value);

        return $value;
    }

    /*
     * Initialize and return a Boolean using:
     * - the query parameter named $queryName, or
     * - the session parameter named $sessionName if the query parameter is absent.
     *
     * The reference field is a form field that is not a checkbox.
     * It allows us to verify whether the form was submitted or loaded directly.
     * In the event of a submission, it enables the checkboxes to be unchecked according to the user's selection.
     * This check is necessary because `$this->request->query->getBoolean($queryName)` returns null 
     * both when a form is submitted with an unchecked checkbox and when the page is loaded directly.
     */
    protected function initBoolean(string $queryName, string $sessionName, ?string $referenceField = null, bool $default = false): bool
    {
        $session = $this->request->getSession();

        if ($referenceField and $this->request->query->has($referenceField)) {
            $value = $this->request->query->getBoolean($queryName);
        } else {
            $value = $this->request->query->getBoolean($queryName) ?: (bool) $session->get($sessionName, $default);
        }

        $reset = $this->request->attributes->get('reset') === 'reset';
        $value = $reset ? $default : $value;

        $this->request->getSession()->set($sessionName, $value);

        return $value;
    }

    protected function csrf_protection(Request $request): bool
    {
        $submittedToken = $request->request->get('_token');

        if (!$this->isCsrfTokenValid('', $submittedToken)) {
            $error = $this->translator->trans(
                'The CSRF token is invalid. Please try to resubmit the form.',
                [],
                'validators'
            );

            $this->addFlash('error', $error);
            return false;
        }
        return true;
    }

    protected function returnError($error, $module = 'Planno', $status = 200): \Symfony\Component\HttpFoundation\Response
    {
        $this->logger->error($module . ':' . $error);
        $response = new Response();
        $response->setContent(json_encode(array('error' => $error)));
        $response->setStatusCode($status);
        $response->headers->set('Content-Type', 'application/json; charset=utf-8');
        return $response;
    }

}
