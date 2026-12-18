<?php

namespace App\EventListener;

use App\Entity\Config;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;

class LoginListener
{
    private EntityManagerInterface $entityManager;

    public function __construct(EntityManagerInterface $em)
    {
        $this->entityManager = $em;
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        $route = $event->getRequest()->getPathInfo();
        $route = ltrim($route, '/');

        $session = $event->getRequest()->getSession();

        $config = $this->entityManager->getRepository(Config::class);
        $url = $config->findOneBy(array('nom' => 'URL'))->getValue();

        // Prevent user accessing to login page if he is already authenticated
        if (!empty($session->get('loginId')) and $route == 'login') {
            $event->setResponse(new RedirectResponse($url));
        }

        // Redirect to the login page if there is no session
        // Except for the following routes
        if (in_array($route, ['accessibility', 'login', 'logout', 'legal-notices', 'ical'])) {
            return;
        }

        if (substr($route, 0, 4) == '_wdt') {
            return;
        }

        if (substr($route, 0, 11) == 'unsubscribe') {
            return;
        }

        // Redirect to the login page if there is no session
        if (empty($session->get('loginId'))) {

            // AJAX requests are not redirected: the login page would be
            // received by the JavaScript code as a successful HTML response
            if ($event->getRequest()->isXmlHttpRequest()) {
                $event->setResponse(new Response('', Response::HTTP_UNAUTHORIZED));
                return;
            }

            $routeParams = array();

            // SSO ticket
            $ticket = $event->getRequest()->get('ticket');
            if ($ticket) {
                $routeParams[] = 'ticket=' . $ticket;
            }

            // Anonymous login
            $login = $event->getRequest()->get('login');
            if ($login and $login === 'anonyme' and $config->findOneBy(array('nom' => 'Auth-Anonyme'))->getValue()) {
                $_SESSION['login_id']=999999999;
                $_SESSION['login_nom']="Anonyme";
                $_SESSION['login_prenom']="";
                $_SESSION['oups']["Auth-Mode"]="Anonyme";

                // Symfony Session
                $session->set('loginId', 9999999999);
            }

            // Requested route
            if (!empty($route)) {
                $routeParams[] = 'redirURL=' . $route;
            }

            $routeParams = !empty($routeParams) ? '?' . implode('&', $routeParams) : null;

            $event->setResponse(new RedirectResponse($url . '/login' . $routeParams));
        }
    }
}
