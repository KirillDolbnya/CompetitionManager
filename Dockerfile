FROM php:8.3-fpm-alpine

ADD --chmod=0755 https://github.com/mlocati/docker-php-extension-installer/releases/download/2.13.4/install-php-extensions /usr/local/bin/

RUN apk add --no-cache \
    zip \
    unzip \
    curl \
    git \
    mysql-client \
    tzdata \
    && install-php-extensions \
        @composer \
        intl \
        gd \
        bcmath \
        pcntl \
        zip \
        pdo_mysql

WORKDIR /var/www/

EXPOSE 9000
