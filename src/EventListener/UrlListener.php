<?php

namespace App\EventListener;

use App\Entity\Config;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;

class UrlListener
{
    private EntityManagerInterface $entityManager;

    public function __construct(EntityManagerInterface $em)
    {
        $this->entityManager = $em;
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();

        // The X-Forwarded-* headers are used only if the request comes
        // from a trusted proxy (TRUSTED_PROXIES, see config/packages/framework.yaml)
        $url = $request->getSchemeAndHttpHost() . $request->getBaseUrl();

        // The URL is checked once per session, and again if it changes
        $session = $request->hasSession() ? $request->getSession() : null;
        if ($session?->get('checkedUrl') === $url) {
            return;
        }

        $config = $this->entityManager
            ->getRepository(Config::class)
            ->findOneBy(array('nom' => 'URL'));

        if ($config->getValue() !== $url) {
            $config->setValue($url);
            $this->entityManager->flush();
        }

        $session?->set('checkedUrl', $url);
    }
}
