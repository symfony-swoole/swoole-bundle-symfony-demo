# Swoole Bundle - Symfony demo

[![CI](https://github.com/symfony-swoole/swoole-bundle-symfony-demo/actions/workflows/ci.yaml/badge.svg)](https://github.com/symfony-swoole/swoole-bundle-symfony-demo/actions/workflows/ci.yaml)

A Symfony 8.2 application served by a Swoole HTTP server through
[`swoole-bundle/swoole-bundle`](https://github.com/symfony-swoole/swoole-bundle): no PHP-FPM, no web server in
front, and the application stays in memory between requests. It runs on every PHP version and extension the
bundle supports, in Docker, with one command.

What you can try in it:

| Page | What it shows |
| --- | --- |
| [`/`](http://localhost:9501/) | Which PHP, extension and worker served you, and how many requests that worker has served. |
| [`/concurrency`](http://localhost:9501/concurrency) | Six requests that wait one second each, sent at once: three seconds on two workers, one second with coroutines. |
| [`/stateful`](http://localhost:9501/stateful) | Why a service with state needs to be declared when one worker serves many requests at once. |
| [`/messenger`](http://localhost:9501/messenger) | A Symfony Messenger message handled by a task worker after the response was sent. |
| [`/session`](http://localhost:9501/session) | Sessions in shared memory, read by every worker. |
| [`:9300/healthz`](http://localhost:9300/healthz) | A liveness endpoint that answers even while every worker is busy. |
| [`:9200/api/server`](http://localhost:9200/api/server) | The bundle's API server: settings, metrics, reload, shutdown (dev only). |

## Quick start

You need [Docker](https://docs.docker.com/get-docker/) with Compose. Nothing else - PHP and Composer run in the
container.

```bash
git clone https://github.com/symfony-swoole/swoole-bundle-symfony-demo.git
cd swoole-bundle-symfony-demo
docker compose up
```

The first start compiles the Swoole extension and installs the dependencies, which takes a few minutes. Then
open <http://localhost:9501>. Edit anything in `src/` or `config/` and the server restarts by itself.

### Another PHP version or extension

Each supported combination has an env file in [`docker/env`](docker/env):

```bash
docker compose --env-file docker/env/php8.5-swoole.env up
```

| | OpenSwoole 26.11 | Swoole 6.3 |
| --- | --- | --- |
| PHP 8.4 | `php8.4-openswoole` (default) | `php8.4-swoole` |
| PHP 8.5 | `php8.5-openswoole` | `php8.5-swoole` |
| PHP 8.6 NTS | `php8.6-openswoole` | not supported by Swoole yet |
| PHP 8.6 ZTS | `php8.6-zts-openswoole` | not supported by Swoole yet |

Each combination gets its own image and its own `vendor/` and `var/` volumes, so switching back and forth is
fast. CI checks every one of them on x64 and arm64.

### Coroutines

The `coroutines` environment runs every request in a coroutine of its own, so a single worker serves many
requests at once while they wait for I/O:

```bash
APP_ENV=coroutines docker compose up
```

Then try [`/concurrency`](http://localhost:9501/concurrency) and [`/stateful`](http://localhost:9501/stateful)
again. Coroutines are **experimental** in swoole-bundle - read the [Coroutines](../../wiki/Coroutines) wiki page
first.

### Production image

```bash
docker compose --profile prod up --build prod
PROD_APP_ENV=coroutines docker compose --profile prod up --build prod
```

The production image has its dependencies and warmed cache baked in, runs no Composer at start and mounts
nothing. Every image runs with OPcache's tracing JIT on, which PHP 8.4 and later ship off; the page footer says
whether it really runs. To build the extension with io_uring instead, add `-f compose.yaml -f compose.io-uring.yaml`
to the command, and read [Performance settings](../../wiki/Performance-settings) first. [Building your own image](../../wiki/Building-your-own-image) explains its Dockerfile.

## Documentation

The [wiki](../../wiki) explains what the demo does and why:

- [Running the demo](../../wiki/Running-the-demo) - combinations, ports, volumes, running it without Docker
- [Environments](../../wiki/Environments) - `dev`, `prod` and `coroutines`, and what differs between them
- [How a Swoole server runs Symfony](../../wiki/How-a-Swoole-server-runs-Symfony) - workers, state, and what to watch out for
- [Coroutines](../../wiki/Coroutines) - stateful services, z-engine, limits
- [Task workers and Messenger](../../wiki/Task-workers-and-Messenger)
- [Server features](../../wiki/Server-features) - health check, API server, access logs, sessions, static files
- [Building your own image](../../wiki/Building-your-own-image)
- [Performance settings](../../wiki/Performance-settings) - the JIT, which the demo turns on, and io_uring, which it can build with
- [Known issues](../../wiki/Known-issues) - workarounds this demo still carries for swoole-bundle v0.37.1, and what v0.37.1 fixed

The bundle's own documentation is in [its repository](https://github.com/symfony-swoole/swoole-bundle#readme).

## Checking it works

[`bin/smoke-test`](bin/smoke-test) checks a running server over HTTP - every page, the shared session, and that
the concurrency and stateful-service demos behave the way the environment promises. It needs only `curl`:

```bash
bin/smoke-test
```

## Contributing

Issues and pull requests are welcome, here and in [swoole-bundle](https://github.com/symfony-swoole/swoole-bundle).
If the demo does not run for you, an issue with the combination you used and the output of `docker compose logs`
helps most.

## License

[MIT](LICENSE). This demo succeeds [k911/swoole-bundle-symfony-demo](https://github.com/k911/swoole-bundle-symfony-demo).
