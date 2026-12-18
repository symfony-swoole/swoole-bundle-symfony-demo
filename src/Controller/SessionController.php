<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\Runtime;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class SessionController extends AbstractController
{
    /**
     * The session lives in a Swoole Table, shared memory every worker reads: whichever worker serves the next
     * request, the count goes on.
     */
    #[Route('/session', name: 'session', methods: ['GET'])]
    public function __invoke(Request $request, Runtime $runtime): Response
    {
        $session = $request->getSession();
        $visits = $session->get('visits', 0) + 1;
        $session->set('visits', $visits);

        return $this->render('session.html.twig', [
            'visits' => $visits,
            'runtime' => $runtime->describe(),
            'worker' => $runtime->worker(),
        ]);
    }
}
