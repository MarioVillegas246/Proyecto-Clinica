FROM php:8.1-apache
RUN apt-get update && apt-get install -y libpq-dev \
    && docker-php-ext-install pdo pdo_pgsql

# Copiar todo el proyecto a la raíz de Apache
COPY . /var/www/html/

# Apuntar el directorio principal (DocumentRoot) únicamente a la carpeta frontend
RUN sed -i 's!/var/www/html!/var/www/html/frontend!g' /etc/apache2/sites-available/000-default.conf

# Crear un Alias en Apache para que la ruta /backend apunte a /var/www/html/backend
RUN echo "Alias /backend /var/www/html/backend" >> /etc/apache2/apache2.conf \
    && echo "<Directory /var/www/html/backend>" >> /etc/apache2/apache2.conf \
    && echo "    Options Indexes FollowSymLinks" >> /etc/apache2/apache2.conf \
    && echo "    AllowOverride All" >> /etc/apache2/apache2.conf \
    && echo "    Require all granted" >> /etc/apache2/apache2.conf \
    && echo "</Directory>" >> /etc/apache2/apache2.conf

EXPOSE 80