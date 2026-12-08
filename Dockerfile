# Ejecuta PHP 8.3 mediante Apache dentro de un contenedor Linux.
FROM php:8.3-apache

# Instala PDO para MySQL y soporte multibyte para validar texto UTF-8.
RUN apt-get update \
    && apt-get install -y --no-install-recommends libonig-dev \
    && docker-php-ext-install pdo_mysql mbstring \
    && rm -rf /var/lib/apt/lists/*

# Copia al contenedor solo los archivos necesarios para servir la aplicación.
WORKDIR /var/www/html
COPY CSS/ ./CSS/
COPY HTML/ ./HTML/
COPY ImagesWeb/ ./ImagesWeb/
COPY JS/ ./JS/
COPY PHP/ ./PHP/
COPY .htaccess ./.htaccess

# Permite que Apache aplique las reglas de protección .htaccess.
RUN printf '<Directory /var/www/html>\n    AllowOverride All\n    Require all granted\n</Directory>\n' \
    > /etc/apache2/conf-available/coresound.conf \
    && a2enconf coresound
