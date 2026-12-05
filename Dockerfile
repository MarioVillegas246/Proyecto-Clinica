FROM php:8.1-apache
RUN apt-get update && apt-get install -y libpq-dev \
    && docker-php-ext-install pdo pdo_pgsql

# Copiar todo el proyecto para mantener la estructura de carpetas (frontend y backend)
COPY . /var/www/html/

# Configurar el directorio raíz de Apache para que apunte directamente a la carpeta frontend/vistas o frontend
RUN sed -i 's!/var/www/html!/var/www/html/frontend!g' /etc/apache2/sites-available/000-default.conf

EXPOSE 80