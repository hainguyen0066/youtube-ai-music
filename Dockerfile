# Stage 1: Compile Rust search/benchmark binary
FROM rust:1.85-slim AS rust-builder
WORKDIR /build
COPY rust-engine/ ./rust-engine/
RUN cd rust-engine && cargo build --release

# Stage 2: Laravel 13 + PHP 8.3 + Rust binary
FROM php:8.3-cli-bookworm
RUN apt-get update && apt-get install -y --no-install-recommends \
    git unzip libsqlite3-dev libzip-dev \
    && docker-php-ext-install pdo_sqlite zip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY . .
COPY --from=rust-builder /build/rust-engine/target/release/rust-music-engine /var/www/html/rust-engine/target/release/rust-music-engine

RUN composer install --no-dev --optimize-autoloader --no-interaction \
    && cp -n .env.example .env || true \
    && touch database/database.sqlite \
    && php artisan key:generate --force \
    && php artisan migrate --force \
    && chmod +x /var/www/html/rust-engine/target/release/rust-music-engine

EXPOSE 10000
CMD ["sh", "-c", "php artisan migrate --force && php artisan serve --host=0.0.0.0 --port=${PORT:-10000}"]

