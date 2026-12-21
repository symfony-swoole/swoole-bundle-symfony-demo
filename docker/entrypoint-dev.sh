#!/bin/sh
# The dev container's entrypoint: brings vendor/ up to date with composer.lock for this PHP version and
# Swoole extension, then runs the command - by default swoole:server:watch, which restarts the server on every
# change to the source.
set -eu

# --no-scripts: the cache is rebuilt below rather than by "cache:clear", which has to boot the cached container
# first - and cannot when the configuration that built it no longer works.
composer-install --no-progress --no-scripts

# A fresh container compiles a fresh cache. Outside of debug mode (the "coroutines" environment) Symfony would
# otherwise go on using a container compiled from an older configuration.
rm -rf var/cache/*

# the schema of the /doctrine page, in the MySQL container of compose.yaml
bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration

exec "$@"
