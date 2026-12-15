FROM php:8.2-apache

# PHP extensions: MySQL, PhpSpreadsheet (gd, zip), misc
COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions pdo_mysql gd zip bcmath intl opcache

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Apache: serve /public, allow Laravel's .htaccess, listen on Railway's $PORT
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
ENV PORT=8080
RUN a2enmod rewrite \
 && sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
 && sed -ri 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf \
 && sed -ri 's/Listen 80/Listen ${PORT}/' /etc/apache2/ports.conf \
 && sed -ri 's/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/' /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html

# Install PHP packages first (cached until composer.lock changes)
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --no-progress

# App code
COPY . .
RUN composer dump-autoload --optimize --no-dev \
 && chown -R www-data:www-data storage bootstrap/cache

CMD ["apache2-foreground"]