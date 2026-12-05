# Imagen para desplegar Bajareque en Dokploy. En XAMPP no se usa: basta con
# copiar la carpeta a htdocs (ver README). PHP 8.2 es la versión de XAMPP.
FROM php:8.2-apache

RUN apt-get update \
 && apt-get install -y --no-install-recommends mariadb-client \
 && rm -rf /var/lib/apt/lists/* \
 && docker-php-ext-install mysqli \
 && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && printf 'date.timezone = America/Panama\nexpose_php = Off\n' > "$PHP_INI_DIR/conf.d/bajareque.ini" \
 && sed -ri 's/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf \
 && printf 'ServerTokens Prod\nServerSignature Off\n' > /etc/apache2/conf-enabled/zz-bajareque.conf

COPY . /var/www/html/
RUN mv /var/www/html/docker/entrypoint.sh /usr/local/bin/bajareque-entrypoint \
 && chmod +x /usr/local/bin/bajareque-entrypoint \
 && rm -rf /var/www/html/docker /var/www/html/Dockerfile /var/www/html/.dockerignore \
 && chown -R www-data:www-data /var/www/html

ENTRYPOINT ["bajareque-entrypoint"]
CMD ["apache2-foreground"]
