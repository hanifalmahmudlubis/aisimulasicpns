FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
# Ekstensi PHP dipasang di tahap berikutnya, jadi syaratnya tidak diperiksa di sini.
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --no-dev --classmap-authoritative --no-scripts

FROM php:8.3-fpm-alpine
COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions opcache pcntl pdo_pgsql redis zip
COPY docker/php.ini $PHP_INI_DIR/conf.d/kisi.ini
COPY docker/fpm.conf /usr/local/etc/php-fpm.d/zz-kisi.conf
WORKDIR /var/www/html
COPY --from=vendor --chown=www-data:www-data /app .
RUN php artisan package:discover && php artisan storage:link && chown -R www-data:www-data storage bootstrap/cache
COPY docker/entrypoint.sh /usr/local/bin/kisi
USER www-data
ENTRYPOINT ["kisi"]
CMD ["php-fpm"]
