FROM php:8.2-apache

# MySQL driver for PHP
RUN docker-php-ext-install mysqli

# Allow .htaccess rules (used to block scripts in assets/uploads)
RUN a2enmod rewrite \
 && sed -ri 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

COPY . /var/www/html/
RUN rm -rf /var/www/html/docs /var/www/html/database \
 && chown -R www-data:www-data /var/www/html/assets/uploads

EXPOSE 80
