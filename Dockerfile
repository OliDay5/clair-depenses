# syntax=docker/dockerfile:1.7

FROM php:8.4.23-apache-bookworm

ARG CLAIR_VERSION=0.6.0

LABEL org.opencontainers.image.title="Clair — Dépenses récurrentes" \
    org.opencontainers.image.description="Gestion privée et hors-ligne des dépenses récurrentes du foyer" \
    org.opencontainers.image.version="${CLAIR_VERSION}" \
    org.opencontainers.image.vendor="Clair — Belgique francophone" \
    org.opencontainers.image.source="https://github.com/OliDay5/clair-depenses" \
    org.opencontainers.image.documentation="https://github.com/OliDay5/clair-depenses#readme"

ENV APACHE_RUN_USER=clair \
    APACHE_RUN_GROUP=clair \
    APACHE_RUN_DIR=/var/run/apache2 \
    APACHE_LOCK_DIR=/var/lock/apache2 \
    DATA_DIR=/app/data \
    TZ=Europe/Brussels

RUN apt-get update \
    && apt-get install -y --no-install-recommends libsqlite3-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_sqlite \
    && rm -rf /var/lib/apt/lists/* \
    && a2enmod headers rewrite \
    && a2dissite 000-default \
    && sed -i 's/^Listen 80$/# Listen 80/' /etc/apache2/ports.conf \
    && groupadd --gid 1000 clair \
    && useradd --uid 1000 --gid 1000 --create-home --shell /usr/sbin/nologin clair \
    && mkdir -p /app/data /var/run/apache2 /var/lock/apache2 \
    && chown -R clair:clair /app/data /var/run/apache2 /var/lock/apache2

COPY --chmod=0644 docker/clair-apache.conf /etc/apache2/sites-available/clair.conf
COPY --chmod=0644 docker/clair-security.ini /usr/local/etc/php/conf.d/clair-security.ini
RUN a2ensite clair

COPY --chown=root:root src /var/www/html/src
COPY --chown=root:root templates /var/www/html/templates
COPY --chown=root:root public /var/www/html/public
COPY --chown=root:root --chmod=0644 Lang.ini /var/www/html/Lang.ini
COPY --chown=root:root --chmod=0644 scripts/generate-config.php /opt/clair/generate-config.php
COPY --chown=root:root --chmod=0644 scripts/backup-database.php /opt/clair/backup-database.php
COPY --chown=root:root --chmod=0644 scripts/container-start.php /opt/clair/container-start.php
COPY --chown=root:root --chmod=0555 scripts/container-entrypoint.sh /opt/clair/container-entrypoint.sh

RUN chmod 0755 /opt/clair \
    && find /var/www/html -type d -exec chmod 0755 {} + \
    && find /var/www/html -type f -exec chmod 0644 {} +

USER clair
EXPOSE 8080
VOLUME ["/app/data"]

HEALTHCHECK --interval=30s --timeout=5s --start-period=10s --retries=3 \
  CMD ["php", "-r", "exit(@file_get_contents('http://127.0.0.1:8080/api/health') === false ? 1 : 0);"]

ENTRYPOINT ["/opt/clair/container-entrypoint.sh"]
CMD ["apache2-foreground"]
