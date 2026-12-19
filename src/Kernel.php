<?php

declare(strict_types=1);

namespace App;

use SwooleBundle\SwooleBundle\Bridge\Symfony\Kernel\CoroutinesSupportingKernel;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\HttpKernel\CacheWarmer\WarmableInterface;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;

/**
 * CoroutinesSupportingKernel is what lets the "coroutines" environment run each request in a coroutine of its
 * own. Where coroutines are off (dev, prod) it only starts z-engine, which swoole-bundle v0.37.1 does on every boot,
 * so one kernel serves every environment.
 *
 * Since Symfony 8.1 MicroKernelTrait has initializeContainer() and getContainerBaseClass() of its own, and the
 * bundle's versions have to win: they install the container that coroutines depend on.
 */
final class Kernel extends BaseKernel implements WarmableInterface
{
    use CoroutinesSupportingKernel;
    use MicroKernelTrait {
        CoroutinesSupportingKernel::initializeContainer insteadof MicroKernelTrait;
        CoroutinesSupportingKernel::getContainerBaseClass insteadof MicroKernelTrait;
    }

    /**
     * @return list<string> An array of allowed values for APP_ENV
     */
    private function getAllowedEnvs(): array
    {
        return ['prod', 'dev', 'test', 'coroutines'];
    }
}
