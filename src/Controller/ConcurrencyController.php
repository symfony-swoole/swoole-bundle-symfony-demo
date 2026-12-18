<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\Runtime;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;

final class ConcurrencyController extends AbstractController
{
    #[Route('/concurrency', name: 'concurrency', methods: ['GET'])]
    public function page(Runtime $runtime): Response
    {
        return $this->render('concurrency.html.twig', [
            'runtime' => $runtime->describe(),
            'worker' => $runtime->worker(),
        ]);
    }

    /**
     * Stands in for a request that waits on I/O: a database query, an HTTP call. Without coroutines the worker
     * is blocked while it waits; with them, usleep() yields and the worker serves other requests meanwhile.
     */
    #[Route('/sleep', name: 'sleep', methods: ['GET'])]
    public function sleep(Runtime $runtime, #[MapQueryParameter] int $ms = 1000): JsonResponse
    {
        $ms = max(0, min($ms, 5000));
        $started = microtime(true);
        usleep($ms * 1000);

        return new JsonResponse([
            ...$runtime->worker(),
            'started' => $started,
            'finished' => microtime(true),
        ]);
    }
}
