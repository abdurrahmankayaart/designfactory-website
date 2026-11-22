FROM php:8.2-apache

# Sistem araçları (composer paketleri için git + unzip)
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libpng-dev libjpeg-dev libwebp-dev libfreetype6-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype \
    && docker-php-ext-install pdo pdo_mysql mysqli gd \
    && rm -rf /var/lib/apt/lists/*

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Apache modülleri
RUN a2enmod rewrite headers deflate expires

# Apache: AllowOverride ve güvenlik başlıkları
RUN printf '%s\n' \
    '<Directory /var/www/html>' \
    '    AllowOverride All' \
    '    Require all granted' \
    '</Directory>' \
    'Header always set X-Content-Type-Options "nosniff"' \
    'Header always set X-Frame-Options "SAMEORIGIN"' \
    'Header always set Referrer-Policy "strict-origin-when-cross-origin"' \
    > /etc/apache2/conf-available/site.conf \
    && a2enconf site

# PHP upload limitleri
RUN printf '%s\n' "upload_max_filesize=25M" "post_max_size=30M" "memory_limit=256M" \
    > /usr/local/etc/php/conf.d/uploads.ini

# Kalıcı uploads klasörü (Coolify volume ile mount edilir)
RUN mkdir -p /var/www/html/uploads && chmod 777 /var/www/html/uploads

# Uygulama dosyaları
COPY html/ /var/www/html/
COPY database/ /var/www/database/

# Composer bağımlılıkları (composer.json varsa)
WORKDIR /var/www/html
RUN if [ -f composer.json ]; then composer install --no-dev --optimize-autoloader --no-interaction; fi

# İzinler
RUN find /var/www/html -type f -name "*.php" -exec chmod 644 {} \; \
    && find /var/www/html -type d -exec chmod 755 {} \; \
    && chmod 777 /var/www/html/uploads

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=5s --retries=3 \
    CMD curl -f http://localhost/ || exit 1
