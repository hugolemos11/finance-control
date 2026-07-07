FROM php:8.4-fpm-alpine

# Install build dependencies and extension libraries
RUN apk add --no-cache \
    postgresql-dev \
    icu-dev \
    libzip-dev \
    autoconf \
    g++ \
    make \
    linux-headers

# Install PHP extensions
RUN docker-php-ext-install pdo_pgsql bcmath intl zip

# Install and enable Redis extension
RUN pecl install redis && docker-php-ext-enable redis

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Clean up dev tools to keep image size small
RUN apk del autoconf g++ make linux-headers

WORKDIR /var/www/html
