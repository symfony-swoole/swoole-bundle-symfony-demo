#!/bin/sh
# Installs the locked dependencies on any supported PHP version and Swoole extension.
#
# composer.lock is resolved on PHP 8.4 with OpenSwoole. Three packages depend on which PHP and which
# extension run, and cannot be locked for all of them at once:
#   - upscale/ext-openswoole and upscale/ext-swoole, which require the extension the bundle runs on;
#   - lisachenko/z-engine (coroutines), which has a release per PHP minor version.
# When the lock does not fit this container, only those three are resolved again; everything else stays
# exactly as locked. On a mounted source tree this rewrites composer.lock: do not commit that change.
set -eu

if composer check-platform-reqs --lock --no-interaction >/dev/null 2>&1; then
    exec composer install --no-interaction "$@"
fi

echo "composer.lock was resolved for another PHP version or Swoole extension;" \
     "resolving upscale/ext-openswoole, upscale/ext-swoole and lisachenko/z-engine for this container." >&2
exec composer update --no-interaction --with-dependencies \
    upscale/ext-openswoole upscale/ext-swoole lisachenko/z-engine "$@"
