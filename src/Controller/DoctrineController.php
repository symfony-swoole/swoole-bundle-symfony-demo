<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Visit;
use App\Repository\VisitRepository;
use App\Service\Runtime;
use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;

final class DoctrineController extends AbstractController
{
    /**
     * Writes a row through the ORM and reads the latest ones back. Each row says which worker, coroutine and
     * database connection served the request.
     */
    #[Route('/doctrine', name: 'doctrine', methods: ['GET'])]
    public function page(
        EntityManagerInterface $entityManager,
        VisitRepository $visits,
        Runtime $runtime,
        #[Autowire('%swoole_bundle_resetter.ping_interval%')]
        int $pingInterval,
    ): Response {
        $connection = $entityManager->getConnection();
        $worker = $runtime->worker();
        $visit = new Visit(
            $worker['worker'],
            $worker['pid'],
            $worker['cid'],
            (int) $connection->fetchOne('SELECT CONNECTION_ID()'),
            new DateTimeImmutable(),
        );
        $entityManager->persist($visit);
        $entityManager->flush();

        return $this->render('doctrine.html.twig', [
            'visit' => $visit,
            'visits' => $visits->latest(10),
            'ping_interval' => $pingInterval,
            'wait_timeout' => (int) $connection->fetchOne('SELECT @@wait_timeout'),
            'runtime' => $runtime->describe(),
            'worker' => $worker,
        ]);
    }

    /**
     * A query that keeps the database busy: SELECT SLEEP(). Without coroutines the worker waits for the answer;
     * with them, the worker serves other requests meanwhile, each on a connection of its own.
     */
    #[Route('/doctrine/sleep', name: 'doctrine_sleep', methods: ['GET'])]
    public function sleep(Connection $connection, Runtime $runtime, #[MapQueryParameter] int $ms = 1000): JsonResponse
    {
        $ms = max(0, min($ms, 5000));
        $started = microtime(true);
        $connectionId = (int) $connection->fetchOne(
            'SELECT CONNECTION_ID() FROM (SELECT SLEEP(?)) AS slept',
            [$ms / 1000],
        );

        return new JsonResponse([
            ...$runtime->worker(),
            'connection' => $connectionId,
            'started' => $started,
            'finished' => microtime(true),
        ]);
    }

    /**
     * The latest visits as JSON, read through the ORM: a short query and the hydration of ten entities.
     */
    #[Route('/doctrine/visits', name: 'doctrine_visits', methods: ['GET'])]
    public function visits(VisitRepository $visits): JsonResponse
    {
        return new JsonResponse(array_map(static fn (Visit $visit): array => [
            'id' => $visit->getId(),
            'worker' => $visit->getWorker(),
            'pid' => $visit->getPid(),
            'coroutine' => $visit->getCoroutine(),
            'connection' => $visit->getConnectionId(),
            'visited_at' => $visit->getVisitedAt()->format(DATE_ATOM),
        ], $visits->latest(10)));
    }
}
