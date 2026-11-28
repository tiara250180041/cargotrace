FROM php:8.3-cli

RUN apt-get update && apt-get install -y --no-install-recommends git unzip libzip-dev libsqlite3-dev \
    && docker-php-ext-install pdo_mysql pdo_sqlite zip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY . .
RUN composer install --no-interaction --prefer-dist \
    && chmod -R 775 storage bootstrap/cache

EXPOSE 8000
CMD ["sh", "-c", "[ -f .env ] || cp .env.example .env; php artisan key:generate --force; php artisan serve --host=0.0.0.0 --port=8000"]
