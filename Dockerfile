# syntax=docker/dockerfile:1

# One Dockerfile for every supported combination of PHP and Swoole/OpenSwoole. Pick one with build args:
#
#   PHP_TAG           the official php image tag: 8.4-cli-alpine3.25, 8.5-cli-alpine3.25, 8.6-nts-alpine3.25,
#                     8.6-zts-alpine3.25 (the php:8.6 images are ZTS unless the tag says "nts")
#   SWOOLE_EXTENSION  openswoole or swoole (Swoole does not support PHP 8.6 yet)
#   SWOOLE_VERSION    a git tag of openswoole/ext-openswoole or swoole/swoole-src
#   SWOOLE_IO_URING   1 builds the extension with io_uring; 0, the default, without. Read the wiki page
#                     "Performance settings" first: the container then needs settings of its own.
#
# compose.yaml sets them from PHP_TAG, SWOOLE_EXTENSION and SWOOLE_VERSION in your shell or in .env.local -
# see the wiki page "Running the demo" for the list of combinations.

ARG PHP_TAG="8.4-cli-alpine3.25"
ARG COMPOSER_TAG="2.9.5"
ARG PIE_TAG="1.6.4-bin"

# PIE, the PHP Installer for Extensions: the php:8.6 images no longer ship pecl.
FROM ghcr.io/php/pie:${PIE_TAG} AS pie
FROM composer:${COMPOSER_TAG} AS composer-bin

# Every extension the demo uses is compiled here, and only the results are copied into the images below,
# so no compiler ends up in them.
FROM php:${PHP_TAG} AS extensions
RUN apk add --no-cache --virtual .build-deps $PHPIZE_DEPS linux-headers git unzip \
        libffi-dev icu-dev openssl-dev
# ffi: lisachenko/z-engine needs it, and coroutines need z-engine. intl: Symfony's string and translation
# components. pcntl: signal handling of swoole:server:watch. pdo_mysql: Doctrine; it talks to MySQL through PHP's
# own streams, which the coroutine hooks of Swoole and OpenSwoole turn non-blocking. opcache is compiled in from
# PHP 8.5 on.
RUN docker-php-ext-install -j"$(nproc)" ffi intl pcntl pdo_mysql && \
    if ! php -m | grep -qi '^zend opcache$'; then docker-php-ext-install opcache; fi
# inotify: lets Hot Module Reload see file changes without polling (Linux only)
RUN --mount=type=bind,from=pie,source=/pie,target=/usr/local/bin/pie \
    pie install --no-cache arnaud-lb/inotify
ARG SWOOLE_EXTENSION="openswoole"
ARG SWOOLE_VERSION="v26.11.1"
ARG SWOOLE_IO_URING="0"
RUN set -eux; \
    if [ "${SWOOLE_EXTENSION}" = "openswoole" ]; then \
        repository="openswoole/ext-openswoole"; io_uring_flags="--enable-io-uring"; \
    else \
        repository="swoole/swoole-src"; io_uring_flags="--enable-iouring --enable-uring-socket"; \
    fi; \
    flags=""; \
    if [ "${SWOOLE_IO_URING}" = "1" ]; then \
        apk add --no-cache liburing-dev; \
        flags="${io_uring_flags}"; \
    fi; \
    git clone --depth 1 --branch "${SWOOLE_VERSION}" "https://github.com/${repository}.git" /tmp/swoole; \
    cd /tmp/swoole; \
    phpize; \
    ./configure ${flags}; \
    make -j"$(nproc)"; \
    make install; \
    docker-php-ext-enable "${SWOOLE_EXTENSION}"; \
    rm -rf /tmp/swoole

FROM php:${PHP_TAG} AS base
ARG SWOOLE_IO_URING="0"
# the shared libraries the extensions above were linked against
RUN apk add --no-cache libstdc++ libffi icu-libs && \
    if [ "${SWOOLE_IO_URING}" = "1" ]; then apk add --no-cache liburing; fi && \
    addgroup -g 1000 -S app && \
    adduser -u 1000 -S -G app app && \
    mkdir -p /app/vendor /app/var && chown -R app:app /app
COPY --from=extensions /usr/local/lib/php/extensions/ /usr/local/lib/php/extensions/
COPY --from=extensions /usr/local/etc/php/conf.d/ /usr/local/etc/php/conf.d/
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-demo.ini
COPY --from=composer-bin /usr/bin/composer /usr/local/bin/composer
COPY docker/composer-install.sh /usr/local/bin/composer-install
WORKDIR /app
# swoole_bundle and php itself report which combination this is on the demo's home page
ARG SWOOLE_EXTENSION="openswoole"
ENV SWOOLE_EXTENSION="${SWOOLE_EXTENSION}" \
    COMPOSER_HOME="/tmp/composer"

# The development image: the source is mounted from the host (see compose.yaml), and the container installs
# the dependencies and restarts the server on every change.
FROM base AS dev
RUN apk add --no-cache git unzip
USER app:app
ENV APP_ENV="dev"
EXPOSE 9501 9200 9300
ENTRYPOINT ["docker/entrypoint-dev.sh"]
CMD ["bin/console", "swoole:server:watch"]

# The production image: dependencies and a warmed cache baked in, no composer at run time.
FROM base AS vendor
USER app:app
COPY --chown=app:app composer.json composer.lock symfony.lock ./
RUN composer-install --no-dev --no-scripts --no-autoloader --prefer-dist --no-progress
COPY --chown=app:app . ./
# The cache is warmed without the JIT, which a one-off command gains nothing from. On arm64 the tracing JIT of PHP
# 8.4 to 8.6 can link a guard to the wrong side trace once its code spans more than 1 MB: when it links a side trace,
# it rewrites every branch whose offset matches the exit's in its low bits, and so also a branch to a label a
# multiple of 2 MB away. With docker/php.ini's limits, dumping the coroutines container compiles enough code for
# that, and on PHP 8.6.1 the warmup crashed with signal 11. No PHP release fixes it yet (December 2026):
# php/php-src#26393.
RUN composer dump-autoload --no-dev --classmap-authoritative && \
    composer dump-env prod && \
    APP_ENV=prod php -d opcache.jit=disable bin/console cache:warmup && \
    APP_ENV=coroutines php -d opcache.jit=disable bin/console cache:warmup

FROM base AS prod
USER app:app
COPY --from=vendor --chown=app:app /app ./
ENV APP_ENV="prod" \
    APP_DEBUG="0"
EXPOSE 9501 9200 9300
ENTRYPOINT ["docker/entrypoint-prod.sh"]
CMD ["bin/console", "swoole:server:run"]

# wrk, the HTTP benchmarking tool, for the "wrk" service of compose.yaml. It needs nothing from the stages above.
FROM alpine:3.23 AS wrk
RUN apk add --no-cache wrk
ENTRYPOINT ["wrk"]
