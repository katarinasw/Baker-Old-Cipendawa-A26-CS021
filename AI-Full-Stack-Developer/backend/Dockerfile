FROM php:8.3-apache
RUN docker-php-ext-install pdo_mysql && a2enmod rewrite && php -r 'exit(function_exists("curl_init") ? 0 : 1);'
COPY . /var/www/html/
RUN chmod -R a+rX . && cp config/railway.php config/config.php && mkdir -p logs uploads && chown -R www-data:www-data logs uploads && \
    printf '%s\n' '<Directory /var/www/html>' 'AllowOverride All' '</Directory>' > /etc/apache2/conf-enabled/baker.conf
CMD ["sh","-ec","sed -i \"s/^Listen 80$/Listen ${PORT:-8080}/\" /etc/apache2/ports.conf; sed -i \"s/*:80>/*:${PORT:-8080}>/\" /etc/apache2/sites-available/000-default.conf; exec apache2-foreground"]
