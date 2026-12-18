<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\Greeter;
use App\Service\Runtime;
use App\Service\UnsafeGreeter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;

final class StatefulController extends AbstractController
{
    #[Route('/stateful', name: 'stateful', methods: ['GET'])]
    public function page(Runtime $runtime): Response
    {
        return $this->render('stateful.html.twig', [
            'runtime' => $runtime->describe(),
            'worker' => $runtime->worker(),
        ]);
    }

    #[Route('/greet', name: 'greet', methods: ['GET'])]
    public function greet(
        Greeter $greeter,
        UnsafeGreeter $unsafeGreeter,
        Runtime $runtime,
        #[MapQueryParameter] string $name = 'world',
    ): JsonResponse {
        $greeter->setName($name);
        $unsafeGreeter->setName($name);

        return new JsonResponse([
            ...$runtime->worker(),
            'expected' => 'Hello, '.$name.'!',
            'greeter' => $greeter->greet(300),
            'unsafe_greeter' => $unsafeGreeter->greet(0),
        ]);
    }
}
