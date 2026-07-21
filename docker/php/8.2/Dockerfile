FROM php:8.2-cli
RUN apt-get update && apt-get install -y git unzip libzip-dev libicu-dev \
 && docker-php-ext-install zip intl pdo_mysql \
 && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
# funiq/geophp is declared as a git:// VCS repo; rewrite to anonymous HTTPS so
# `composer install` resolves the public fork without SSH keys.
RUN git config --global url."https://github.com/".insteadOf "git://github.com/"
WORKDIR /app
