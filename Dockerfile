FROM php:8.2-apache
RUN apt-get update && apt-get install -y --no-install-recommends libpng-dev libjpeg62-turbo-dev libwebp-dev libonig-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install mysqli gd mbstring \
    && rm -rf /var/lib/apt/lists/*
COPY docker/php.ini /usr/local/etc/php/conf.d/fixflow.ini
COPY docker/apache.conf /etc/apache2/conf-enabled/fixflow.conf
COPY docker/start.sh /usr/local/bin/fixflow-start
RUN sed -i 's/\r$//' /usr/local/bin/fixflow-start && chmod +x /usr/local/bin/fixflow-start \
    && mkdir -p /var/www/storage/uploads /var/lib/php/sessions \
    && chown -R www-data:www-data /var/www/storage /var/lib/php/sessions
CMD ["fixflow-start"]
