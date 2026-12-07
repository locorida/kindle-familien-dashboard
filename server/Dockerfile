# syntax=docker/dockerfile:1

# Emoji-Schrift (Noto Emoji, schwarz-weiß, Lizenz OFL) für Termine wie „🎾 Tennis“.
# GD kann Zeichen über U+FFFF nicht zeichnen; werkzeuge/emoji-schrift.py legt die
# Emojis deshalb zusätzlich in den privaten Bereich U+E000–U+EAFF (siehe lib/zeichnen.php).
# Die Schrift ist auf einen festen Stand gepinnt und per Prüfsumme gesichert.
# Neue Emojis aus späteren Unicode-Versionen: Commit und Prüfsummen hier erneuern.
FROM --platform=$BUILDPLATFORM python:3.13-slim AS emoji
ARG NOTO_EMOJI=https://raw.githubusercontent.com/google/fonts/8b0a1d0f5983c89bc2b93f1b5fb55f9e252744b5/ofl/notoemoji
RUN pip install --no-cache-dir --root-user-action=ignore fonttools==4.56.0
ADD --checksum=sha256:de6c18832938afc99caf132b39d6a30a19bac7f2e812e28db2535b4608d27551 \
    ${NOTO_EMOJI}/NotoEmoji%5Bwght%5D.ttf /schrift/NotoEmoji-quelle.ttf
ADD --checksum=sha256:500bb1ccf43df7bbb522112f9133a52b16e1c35e809632f5d8609b179152de5b \
    ${NOTO_EMOJI}/OFL.txt /schrift/OFL.txt
COPY werkzeuge/emoji-schrift.py /schrift/
RUN python /schrift/emoji-schrift.py /schrift/NotoEmoji-quelle.ttf /schrift/NotoEmoji.ttf

FROM php:8.5-apache

# GD mit FreeType (für Schriften), DejaVu-Schriften, Zeitzonendaten.
# mbstring (Umlaute, Zeilenumbruch) bringt das PHP-Image bis 8.5 selbst mit, ab 8.6
# nicht mehr – dann wird es hier nachinstalliert. So übersteht das Image auch das
# nächste PHP-Update.
RUN apt-get update \
 && apt-get install -y --no-install-recommends \
        libfreetype6-dev libpng-dev libjpeg62-turbo-dev \
        fonts-dejavu-core fonts-dejavu-extra tzdata \
 && docker-php-ext-configure gd --with-freetype --with-jpeg \
 && docker-php-ext-install -j"$(nproc)" gd \
 && if ! php -m | grep -qi '^mbstring$'; then \
        apt-get install -y --no-install-recommends libonig-dev \
     && docker-php-ext-install -j"$(nproc)" mbstring; \
    fi \
 && php -m | grep -qi '^mbstring$' \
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

COPY --from=emoji /schrift/NotoEmoji.ttf /schrift/OFL.txt /usr/share/fonts/truetype/noto-emoji/

# Programm (nicht über das Web erreichbar) und die zwei Webseiten
COPY lib/ /app/lib/
COPY test/ /app/test/
COPY beispiel/ /app/beispiel/
COPY public/ /var/www/html/
# Startwerte – im Betrieb per Volume durch die eigenen Dateien ersetzt
COPY config.beispiel.php /app/config.php
COPY erinnerungen.beispiel.txt /app/erinnerungen.txt

EXPOSE 80
