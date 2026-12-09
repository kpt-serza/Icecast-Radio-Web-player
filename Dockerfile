FROM php:8.4-apache
RUN sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf \
 && printf 'ServerTokens Prod\nServerSignature Off\n<Directory /var/www/html/public>\nOptions -Indexes\nAllowOverride None\n</Directory>\n' > /etc/apache2/conf-available/player-security.conf \
 && a2enconf player-security
WORKDIR /var/www/html
COPY public/ public/
COPY src/ src/
HEALTHCHECK --interval=30s --timeout=5s --start-period=10s --retries=3 CMD php -r 'exit(@file_get_contents("http://127.0.0.1/") === false ? 1 : 0);'
