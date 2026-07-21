FROM php:8.4-fpm

# Install system dependencies
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libzip-dev \
    libpq-dev \
    libicu-dev \
    libonig-dev \
    libsodium-dev \
    && docker-php-ext-install \
    pdo \
    pdo_pgsql \
    intl \
    zip \
    sodium \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /var/www/html

# Copy composer files
COPY composer.json composer.lock ./

# Install dependencies
RUN composer install --no-scripts --no-autoloader --prefer-dist

# Copy application files
COPY . .

# Generate autoload files
RUN composer dump-autoload --optimize

# Create necessary directories and set permissions
# (var/uploads est monté sur un volume nommé en dev : le créer ici owned www-data
#  garantit que le volume s'initialise avec les bons droits d'écriture.)
RUN mkdir -p /var/www/html/var/uploads/documents && \
    chown -R www-data:www-data /var/www/html/var && \
    chmod -R 775 /var/www/html/var

EXPOSE 9000

CMD ["php-fpm"]
