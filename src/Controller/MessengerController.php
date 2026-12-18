<?php

declare(strict_types=1);

namespace App\Controller;

use App\Message\LuckyNumber;
use App\Service\Runtime;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;

final class MessengerController extends AbstractController
{
    #[Route('/messenger', name: 'messenger', methods: ['GET'])]
    public function __invoke(MessageBusInterface $bus, Runtime $runtime): Response
    {
        $number = random_int(0, 100);
        $bus->dispatch(new LuckyNumber($number, (int) getmypid()));

        return $this->render('messenger.html.twig', [
            'lucky_number' => $number,
            'runtime' => $runtime->describe(),
            'worker' => $runtime->worker(),
        ]);
    }
}
