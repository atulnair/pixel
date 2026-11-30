# Production image for Fly.io
# Use Unit variant (not fpm-nginx): Fly's init is always PID 1, so s6-overlay fails.
# Frontend assets are built locally (public/build) and copied in.
FROM serversideup/php:8.4-unit
USER root
WORKDIR /var/www/html

# Filament requires ext-intl
RUN install-php-extensions intl

COPY --chown=www-data:www-data composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts

COPY --chown=www-data:www-data . .
COPY --chown=www-data:www-data public/build ./public/build

RUN mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
 && chmod -R 775 storage bootstrap/cache \
 && composer dump-autoload --optimize \
 && php artisan package:discover --ansi || true \
 && php artisan filament:assets || true \
 && chown -R www-data:www-data storage bootstrap/cache

RUN mkdir -p /data && chown www-data:www-data /data || true

COPY docker/00-sqlite.sh /etc/entrypoint.d/00-sqlite.sh
RUN chmod +x /etc/entrypoint.d/00-sqlite.sh

ENV AUTORUN_ENABLED=true
ENV AUTORUN_LARAVEL_MIGRATION=true
ENV AUTORUN_LARAVEL_STORAGE_LINK=true
ENV AUTORUN_LARAVEL_OPTIMIZE=true
ENV PHP_OPCACHE_ENABLE=1
ENV DB_CONNECTION=sqlite
ENV DB_DATABASE=/data/database.sqlite
ENV SSL_MODE=off

USER www-data
