FROM composer:2.8 AS deps
WORKDIR /app
COPY composer.json ./
RUN composer install --no-interaction --prefer-dist --no-progress --ignore-platform-req=php

FROM php:8.4-cli-alpine
WORKDIR /app
COPY --from=deps /app/vendor ./vendor
COPY --from=deps /app/composer.lock ./composer.lock
COPY composer.json phpunit.xml.dist phpstan.neon ./
COPY src ./src
COPY tests ./tests
RUN php -l src/Controller/HealthController.php && php vendor/bin/phpstan analyse --no-progress && php vendor/bin/phpunit
CMD ["php", "-r", "require 'vendor/autoload.php'; $c=new App\\Controller\\HealthController(); echo $c->health()->getContent().PHP_EOL;"]
