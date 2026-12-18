<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\RequestCounter;
use App\Service\Runtime;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'home', methods: ['GET'])]
    public function __invoke(Runtime $runtime, RequestCounter $counter): Response
    {
        return $this->render('home.html.twig', [
            'lucky_number' => random_int(0, 100),
            'runtime' => $runtime->describe(),
            'worker' => $runtime->worker(),
            'served' => $counter->increment(),
        ]);
    }
}
