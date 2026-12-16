FROM php:8.3-apache

RUN docker-php-ext-install pdo_mysql \
 && a2enmod rewrite headers \
 && a2dissite 000-default \
 && : > /etc/apache2/ports.conf

COPY docker/apache.conf /etc/apache2/sites-enabled/polarix.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/polarix.ini

# La aplicación no necesita Composer para funcionar: solo las pruebas lo usan.
WORKDIR /var/www/polarix
COPY bin/instalar.php bin/
COPY database/schema.sql database/
COPY docker/entrada.sh docker/
COPY src src
COPY public public

USER www-data
EXPOSE 8080
HEALTHCHECK --interval=15s --timeout=5s --start-period=40s --retries=5 \
  CMD curl -fsS http://127.0.0.1:8080/api/salud || exit 1
CMD ["sh", "docker/entrada.sh"]
