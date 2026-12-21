#!/bin/sh
# The production image's entrypoint: brings the database schema up to date, then runs the command - by default
# swoole:server:run. That suits the demo's single container. With several containers of one application, run the
# migrations once per deployment instead.
set -eu

bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration

exec "$@"
