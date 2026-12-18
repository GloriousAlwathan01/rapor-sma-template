# Untuk mencoba aplikasi di satu komputer. Jalankan "docker compose up -d" di folder ini, lalu buka http://localhost:8000
FROM composer:2 AS pustaka
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --optimize --no-dev --no-scripts

FROM php:8.3-cli
RUN apt-get update && apt-get install -y --no-install-recommends libpng-dev libjpeg62-turbo-dev libwebp-dev libfreetype6-dev libzip-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql gd zip exif \
    && rm -rf /var/lib/apt/lists/* \
    && printf 'upload_max_filesize=16M\npost_max_size=20M\nmemory_limit=512M\nexpose_php=Off\n' > /usr/local/etc/php/conf.d/rapor.ini
WORKDIR /app
COPY --from=pustaka /app /app
# .env disimpan di dalam folder storage, supaya ikut tersimpan di volume dan tidak hilang saat kontainer dibuat ulang
RUN mkdir -p storage/app storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && ln -s storage/.env .env \
    && chown -R www-data:www-data /app
USER www-data
ENV PHP_CLI_SERVER_WORKERS=4
EXPOSE 8000
# artisan dipanggil sekali supaya .env dan kode pemasangan langsung dibuat, tanpa menunggu halaman dibuka
CMD ["sh", "-c", "php artisan --version >/dev/null; exec php -S 0.0.0.0:8000 -t public jalankan.php"]
