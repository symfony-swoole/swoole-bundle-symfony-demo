<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\VisitRepository;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

/**
 * One load of the /doctrine page, with the worker, the coroutine and the database connection that served it.
 */
#[ORM\Entity(repositoryClass: VisitRepository::class)]
class Visit
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    public function __construct(
        #[ORM\Column]
        private int $worker,
        #[ORM\Column]
        private int $pid,
        #[ORM\Column]
        private int $coroutine,
        #[ORM\Column]
        private int $connectionId,
        #[ORM\Column]
        private DateTimeImmutable $visitedAt,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getWorker(): int
    {
        return $this->worker;
    }

    public function getPid(): int
    {
        return $this->pid;
    }

    public function getCoroutine(): int
    {
        return $this->coroutine;
    }

    public function getConnectionId(): int
    {
        return $this->connectionId;
    }

    public function getVisitedAt(): DateTimeImmutable
    {
        return $this->visitedAt;
    }
}
