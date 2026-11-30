FROM php:8.4-apache

# Extensión mysqli para conectarse a MySQL (laboratorio 6)
RUN docker-php-ext-install mysqli

# Configuración de producción: los errores de PHP no se muestran en la página
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY . /var/www/html/
