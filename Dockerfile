FROM php:8.3-apache

# Install required PHP extensions for SOAMS + MySQL + PHPMailer
RUN docker-php-ext-install pdo pdo_mysql mysqli \
    && a2enmod rewrite headers

WORKDIR /var/www/html
COPY . /var/www/html

# Ensure writable backups directory
RUN mkdir -p /var/www/html/backups \
    && chown -R www-data:www-data /var/www/html/backups \
    && chmod -R 755 /var/www/html

# Support dynamic PORT environment variable (Render / Railway)
CMD sh -c 'sed -i "s/80/${PORT:-80}/g" /etc/apache2/sites-available/000-default.conf /etc/apache2/ports.conf && apache2-foreground'
