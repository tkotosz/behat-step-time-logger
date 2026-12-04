# Development image for this extension: PHP command line with Composer.
# The PHP version is a build argument, so the tests can run on every supported PHP version.
ARG PHP_VERSION=8.5
FROM php:${PHP_VERSION}-cli

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2.10 /usr/bin/composer /usr/bin/composer

# The container runs as the host user (see docker-compose.yml): give Composer a writable home
ENV COMPOSER_HOME=/tmp/composer

WORKDIR /app
