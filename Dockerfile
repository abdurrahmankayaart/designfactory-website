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

# Apache: AllowOverride, güvenlik başlıkları (HSTS/CSP dahil), sürüm gizleme
COPY docker/apache-site.conf /etc/apache2/conf-available/site.conf
RUN a2enconf site

# PHP upload limitleri
RUN printf '%s\n' "upload_max_filesize=64M" "post_max_size=70M" "memory_limit=256M" \
    > /usr/local/etc/php/conf.d/uploads.ini

# PHP güvenlik sertleştirme (zz- öneki en son yüklenir, önceki ayarları ezer)
COPY docker/php-hardening.ini /usr/local/etc/php/conf.d/zz-hardening.ini

# Kalıcı uploads klasörü (Coolify volume ile mount edilir)
RUN mkdir -p /var/www/html/uploads && chmod 777 /var/www/html/uploads

# Uygulama dosyaları
COPY html/ /var/www/html/
COPY database/ /var/www/database/

# Composer bağımlılıkları (composer.json varsa)
WORKDIR /var/www/html
# PHPMailer opsiyonel (SMTP ayarlıysa kullanılır). Composer advisory filtresi veya ağ
# sorunu build'i kırmasın: başarısızsa atlanır, uygulama mail() fallback'ine döner.
RUN if [ -f composer.json ]; then composer install --no-dev --optimize-autoloader --no-interaction --no-audit || echo "composer atlandi (opsiyonel bagimlilik)"; fi

# İzinler
RUN find /var/www/html -type f -name "*.php" -exec chmod 644 {} \; \
    && find /var/www/html -type d -exec chmod 755 {} \; \
    && chmod 777 /var/www/html/uploads

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=5s --retries=3 \
    CMD curl -f http://localhost/ || exit 1
