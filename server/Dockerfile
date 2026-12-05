FROM php:8.6-apache

# GD mit FreeType (für Schriften), DejaVu-Schriften, Zeitzonendaten
RUN apt-get update \
 && apt-get install -y --no-install-recommends \
        libfreetype6-dev libpng-dev libjpeg62-turbo-dev \
        fonts-dejavu-core fonts-dejavu-extra tzdata \
 && docker-php-ext-configure gd --with-freetype --with-jpeg \
 && docker-php-ext-install -j"$(nproc)" gd \
 && rm -rf /var/lib/apt/lists/*

ENV TZ=Europe/Berlin \
    APP_DIR=/app

RUN ln -snf /usr/share/zoneinfo/$TZ /etc/localtime && echo "$TZ" > /etc/timezone \
 && { \
      echo 'date.timezone = Europe/Berlin'; \
      echo 'expose_php = Off'; \
      echo 'display_errors = Off'; \
      echo 'log_errors = On'; \
      echo 'error_log = /dev/stderr'; \
      echo 'memory_limit = 128M'; \
    } > /usr/local/etc/php/conf.d/dashboard.ini \
 && { \
      echo 'ServerName kindle-dashboard'; \
      echo 'ServerTokens Prod'; \
      echo 'ServerSignature Off'; \
    } > /etc/apache2/conf-enabled/dashboard.conf \
 && mkdir -p /app/cache && chown www-data:www-data /app/cache

# Programm (nicht über das Web erreichbar) und die zwei Webseiten
COPY lib/ /app/lib/
COPY test/ /app/test/
COPY beispiel/ /app/beispiel/
COPY public/ /var/www/html/
# Startwerte – im Betrieb per Volume durch die eigenen Dateien ersetzt
COPY config.beispiel.php /app/config.php
COPY erinnerungen.beispiel.txt /app/erinnerungen.txt

EXPOSE 80
