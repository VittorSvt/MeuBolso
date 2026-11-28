FROM php:8.3-apache

RUN docker-php-ext-install pdo pdo_mysql

RUN a2enmod rewrite

COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf

RUN echo "display_errors=Off" > /usr/local/etc/php/conf.d/meubolso.ini \
    && echo "log_errors=On" >> /usr/local/etc/php/conf.d/meubolso.ini \
    && echo "expose_php=Off" >> /usr/local/etc/php/conf.d/meubolso.ini

WORKDIR /var/www/html

COPY . .
