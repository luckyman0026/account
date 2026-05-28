FROM php:8.3-cli

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json phpunit.xml ./
COPY src ./src
COPY tests ./tests

RUN composer install --no-interaction

CMD ["vendor/bin/phpunit"]
