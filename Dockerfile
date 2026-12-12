FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends ffmpeg libzip-dev libpng-dev libjpeg-dev libfreetype6-dev unzip git \
 && docker-php-ext-configure gd --with-freetype --with-jpeg \
 && docker-php-ext-install pdo_mysql zip gd \
 && a2dismod mpm_event mpm_worker || true && a2enmod mpm_prefork rewrite headers expires \
 && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
RUN { echo 'upload_max_filesize=64M'; echo 'post_max_size=64M'; echo 'memory_limit=512M'; echo 'max_execution_time=300'; echo 'date.timezone=Asia/Kolkata'; } > /usr/local/etc/php/conf.d/jalon.ini
WORKDIR /var/www/backend
COPY backend/composer.json backend/composer.lock ./
RUN composer install --no-dev --optimize-autoloader --no-interaction --no-scripts
COPY backend/ ./
RUN sed -ri 's#/var/www/html#/var/www/backend/public#g' /etc/apache2/sites-available/*.conf /etc/apache2/apache2.conf \
 && sed -ri 's#AllowOverride None#AllowOverride All#g' /etc/apache2/apache2.conf \
 && chown -R www-data:www-data storage
COPY docker-start.sh /usr/local/bin/docker-start.sh
RUN chmod +x /usr/local/bin/docker-start.sh
CMD ["docker-start.sh"]
