FROM php:8.2-apache

RUN docker-php-ext-install pdo pdo_mysql \
    && a2enmod rewrite

WORKDIR /var/www/html

COPY . /var/www/html
COPY apache-vhost.conf /etc/apache2/sites-available/000-default.conf

EXPOSE 80
