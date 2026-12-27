FROM php:8.3-apache

# Install dependensi sistem, Node.js 22 (untuk Vite 8 & Tailwind v4), dan ekstensi PHP
RUN apt-get update && apt-get install -y \
    ca-certificates curl gnupg git zip unzip \
    libpng-dev libonig-dev libxml2-dev libzip-dev libicu-dev \
    && curl -fsSL https://deb.nodesource.com/setup_22.x | bash - \
    && apt-get install -y nodejs \
    && docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd zip intl \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Aktifkan mod_rewrite Apache, arahkan DocumentRoot ke /public, dan izinkan .htaccess Laravel
RUN a2enmod rewrite
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf
RUN sed -i '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY . .

# Install dependensi Laravel & build aset Vite
RUN composer install --no-dev --optimize-autoloader
RUN npm install && npm run build

# Buat symlink storage (jika belum ada) & atur izin folder
RUN php artisan storage:link || true
RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

EXPOSE 80

# Gunakan baris ini jika tabel & data sudah di-import manual dari file .sql ke Aiven
CMD ["apache2-foreground"]