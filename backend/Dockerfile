FROM php:8.3-cli

# Instalar dependencias del sistema y PDO MySQL
RUN apt-get update && apt-get install -y --no-install-recommends libzip-dev unzip \
    && docker-php-ext-install pdo_mysql zip \
    && rm -rf /var/lib/apt/lists/*

# Instalar Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Configurar la carpeta de trabajo
WORKDIR /app

# Instalar dependencias primero para aprovechar cache de capas
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-scripts --optimize-autoloader

# Copiar aplicación y completar autoload / permisos
COPY . .
RUN composer dump-autoload --optimize \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

# Iniciar el servidor en Render (ejecutando migraciones idempotentes automáticamente)
CMD php artisan config:clear && (php artisan migrate --force || true) && php artisan serve --host=0.0.0.0 --port=${PORT:-8000}
