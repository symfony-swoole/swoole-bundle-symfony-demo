<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Counts the requests the current worker has served.
 *
 * A worker is one long-running process: the container, and every service in it, outlives the request that
 * built it. This counter only ever goes up, because nothing tears it down between requests - which is where the
 * speed comes from, and why a service must never keep one request's data for the next one.
 */
final class RequestCounter
{
    private int $count = 0;

    public function increment(): int
    {
        return ++$this->count;
    }
}
