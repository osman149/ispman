# BOL ISP Manager — Docker image
# Multi-platform build for ghcr.io/osman149/ispman
# Runs on cPanel-compatible PHP 8.2+ with Apache

FROM php:8.2-apache AS builder

# System dependencies and PHP extensions
RUN apt-get update && apt-get install -y \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libzip-dev \
    libicu-dev \
    libonig-dev \
    libxml2-dev \
    libssl-dev \
    zip \
    unzip \
    curl \
    git \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        pdo_mysql \
        mbstring \
        exif \
        pcntl \
        bcmath \
        gd \
        intl \
        zip \
        soap \
        sockets \
    && a2enmod rewrite

# Apache document root -> public/
ENV APACHE_DOCUMENT_ROOT /var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# Application code
WORKDIR /var/www/html
COPY . /var/www/html

# Writable directories required at runtime
RUN mkdir -p storage/backups storage/logs storage/cache storage/sessions \
    && chown -R www-data:www-data storage config public \
    && chmod -R 775 storage config

# Remove installer-generated env from image (created at runtime)
RUN rm -f config/env.php

EXPOSE 80

# Healthcheck
HEALTHCHECK --interval=30s --timeout=10s --start-period=10s --retries=3 \
    CMD curl -f http://localhost/ || exit 1

CMD ["apache2-foreground"]
