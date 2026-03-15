FROM php:8.2-fpm

RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libpq-dev \
    libonig-dev \
    libzip-dev \
    zip \
    curl \
    gnupg \
    build-essential \
    autoconf \
    pkg-config \
    libssl-dev \
 && docker-php-ext-install pdo pdo_pgsql mbstring zip \
 && pecl install redis || true \
 && docker-php-ext-enable redis || true

# Install composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

EXPOSE 9000

CMD ["php-fpm"]
