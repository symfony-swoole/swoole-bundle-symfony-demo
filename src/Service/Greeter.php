<?php

declare(strict_types=1);

namespace App\Service;

/**
 * A service with state: the name is set by one call and read by the next.
 *
 * That is fine while a worker serves one request at a time. With coroutines, one worker serves many requests
 * at once, and a request that waits (here: sleeps) lets another one run in between - which then overwrites the
 * name. Listing the class in swoole.platform.coroutines.stateful_services gives each coroutine an instance of
 * its own. Greeter is listed there; UnsafeGreeter, the same class, is not.
 */
class Greeter
{
    private string $name = 'nobody';

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function greet(int $afterMilliseconds): string
    {
        usleep($afterMilliseconds * 1000);

        return 'Hello, '.$this->name.'!';
    }
}
