# syntax=docker/dockerfile:1
# ------------------------------------------------------------------
# SIMBAPE — image RUNTIME saja (PHP-FPM + Node + Composer), pola sama dgn
# siDoPerjadin di server yang sama. Kode TIDAK di-COPY ke image — di-mount
# dari host lewat docker-compose.yml (`.:/var/www/html`):
#   - git pull langsung kepakai (restart app krn opcache validate_timestamps=0).
#   - vendor/, node_modules/, public/build/ dibuat lewat:
#       docker compose exec app composer install --no-dev -o
#       docker compose exec app npm ci && npm run build
#   - Rebuild image hanya kalau ekstensi PHP / paket OS berubah.
# LibreOffice Writer hanya untuk kop surat Word (PDF tetap dompdf, Excel maatwebsite/excel).
# ------------------------------------------------------------------

FROM php:8.3-fpm

RUN apt-get update && apt-get install -y --no-install-recommends \
        libreoffice-writer \
        fonts-dejavu \
        fonts-liberation \
        fonts-crosextra-carlito \
        fonts-crosextra-caladea \
        git \
        unzip \
        curl \
        gnupg \
        libzip-dev \
        libpng-dev \
        libjpeg62-turbo-dev \
        libfreetype6-dev \
        libonig-dev \
        libxml2-dev \
        libicu-dev \
    && curl -fsSL https://deb.nodesource.com/setup_20.x | bash - \
    && apt-get install -y --no-install-recommends nodejs \
    && rm -rf /var/lib/apt/lists/*

RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_mysql \
        mbstring \
        bcmath \
        gd \
        zip \
        exif \
        intl \
        opcache

COPY docker/php/opcache.ini /usr/local/etc/php/conf.d/zz-opcache.ini
COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/php/www.conf /usr/local/etc/php-fpm.d/zz-www.conf

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

# Container jalan sbg root supaya composer/npm bisa tulis ke bind-mount host;
# worker PHP-FPM tetap jalan sbg www-data lewat www.conf.
ENV HOME=/tmp

ENTRYPOINT ["entrypoint.sh"]
CMD ["php-fpm"]
