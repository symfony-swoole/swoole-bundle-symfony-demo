<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Message\LuckyNumber;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/**
 * Runs in a task worker, a process of its own: the request that sent the message has already been answered.
 */
#[AsMessageHandler]
final readonly class LuckyNumberHandler
{
    public function __construct(
        private LoggerInterface $logger,
    ) {
    }

    public function __invoke(LuckyNumber $message): void
    {
        $this->logger->notice('Your lucky number is {number}. Sent by the worker with pid {sender}, handled by pid {pid}.', [
            'number' => $message->number,
            'sender' => $message->sentByPid,
            'pid' => getmypid(),
        ]);
    }
}
