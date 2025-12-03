# Usa una imagen base de PHP 8.2 con Apache
FROM php:8.2-apache

# Instala extensiones necesarias
RUN apt-get update && apt-get install -y \
    git \
    zip \
    unzip \
    && rm -rf /var/lib/apt/lists/*

# Instala Composer
COPY --from=composer:2.7 /usr/bin/composer /usr/bin/composer

# Copia el código del proyecto
COPY . /var/www/html

# Copia el archivo .htaccess y apache.conf
COPY .htaccess /var/www/html/.htaccess
COPY apache.conf /etc/apache2/sites-available/000-default.conf

# Instala dependencias
WORKDIR /var/www/html
RUN composer install --optimize-autoloader --no-dev

# Configura permisos
RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

# Exponer puerto 80 (Render lo maneja automáticamente)
EXPOSE 80

# Iniciar Apache
CMD ["apache2-foreground"]
