FROM php:8.4-apache-trixie

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

RUN apt-get update && apt-get install -y --no-install-recommends \
    libzip-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql zip bcmath opcache \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

ENV APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr

# Serve only public/, with Laravel's .htaccess handling API routes.
RUN sed -ri 's!/var/www/html!/app/public!g' /etc/apache2/sites-available/*.conf \
    && printf '%s\n' '<Directory /app/public>' '    AllowOverride All' \
        '    Require all granted' '</Directory>' > /etc/apache2/conf-available/bookshelf.conf \
    && a2enconf bookshelf && a2enmod rewrite

WORKDIR /app

COPY . .

RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 80

CMD ["apache2-foreground"]
