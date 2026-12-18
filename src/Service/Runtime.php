<?php

declare(strict_types=1);

namespace App\Service;

use SwooleBundle\SwooleBundle\Server\HttpServer;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Kernel;

/**
 * What the demo's pages say about the process that served them: which PHP, which Swoole extension, which worker.
 */
final readonly class Runtime
{
    public function __construct(
        private HttpServer $server,
        #[Autowire('%kernel.environment%')]
        private string $environment,
        #[Autowire('%swoole_bundle.coroutines_support.enabled%')]
        private bool $coroutines,
    ) {
    }

    /**
     * @return array<string, string>
     */
    public function describe(): array
    {
        $extension = $this->extension();

        return [
            'PHP' => PHP_VERSION.(PHP_ZTS ? ' ZTS' : ' NTS'),
            'Extension' => $extension.' '.phpversion($extension),
            'Symfony' => Kernel::VERSION,
            'Environment' => $this->environment,
            'Coroutines' => $this->coroutines ? 'on' : 'off',
        ];
    }

    /**
     * @return array{worker: int, pid: int, cid: int}
     */
    public function worker(): array
    {
        return [
            'worker' => $this->server->getServer()->worker_id,
            'pid' => getmypid(),
            'cid' => $this->coroutineId(),
        ];
    }

    public function extension(): string
    {
        return extension_loaded('openswoole') ? 'openswoole' : 'swoole';
    }

    /**
     * The coroutine this code runs in, or -1 outside of one. OpenSwoole runs every request in a coroutine, even
     * where swoole-bundle's coroutines are off: what that setting changes is whether the application lets other
     * requests run while one waits.
     */
    private function coroutineId(): int
    {
        return extension_loaded('openswoole') ? \OpenSwoole\Coroutine::getCid() : \Swoole\Coroutine::getCid();
    }
}
