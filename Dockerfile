# One image for the demo on Render: PHP 8.4 runs the app, Node builds the front end.
# The build needs both because the Wayfinder plugin calls `php artisan` while Vite runs.
FROM php:8.4-cli-bookworm

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libzip-dev libpng-dev libicu-dev \
    && docker-php-ext-install zip gd intl bcmath calendar \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY --from=node:24-bookworm-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:24-bookworm-slim /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s /usr/local/lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx

WORKDIR /app

# Dev packages stay installed: the demo seeder uses Faker.
COPY composer.json composer.lock ./
RUN composer install --no-scripts --no-autoloader --prefer-dist --no-interaction

COPY package.json package-lock.json ./
RUN npm ci

COPY . .
RUN composer dump-autoload --no-interaction \
    && php artisan package:discover --ansi \
    && npm run build \
    && rm -rf node_modules \
    && chmod +x docker/start.sh

# Demo settings. APP_KEY and APP_URL come from the host's environment.
ENV APP_ENV=production \
    APP_DEBUG=false \
    DB_CONNECTION=sqlite \
    SESSION_DRIVER=database \
    CACHE_STORE=database \
    QUEUE_CONNECTION=sync \
    LOG_CHANNEL=stderr \
    MAIL_MAILER=log \
    PHP_CLI_SERVER_WORKERS=4

EXPOSE 10000
CMD ["docker/start.sh"]
