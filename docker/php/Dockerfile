FROM php:8.2-fpm

# System deps for Laravel
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    curl \
    libzip-dev \
    libssl-dev \
    pkg-config \
    && rm -rf /var/lib/apt/lists/*

# PHP extensions
RUN docker-php-ext-install pdo_mysql zip

# MongoDB PECL extension
RUN pecl install mongodb && docker-php-ext-enable mongodb

# Redis PECL extension (Laravel Redis facade / phpredis client)
RUN pecl install redis \
    && docker-php-ext-enable redis

# Composer v2 from official image
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www

EXPOSE 9000
