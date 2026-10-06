# Dockerfile -- PHP 8.3 + Apache for the challenge web app.
# The stock php:apache image does NOT include the MySQL driver, so we install
# pdo_mysql here. Without this, every page fails with "could not find driver".
FROM php:8.3-apache

RUN docker-php-ext-install pdo pdo_mysql \
    && a2enmod rewrite

# Bake the app in so the image is self-contained for deployment.
# (In local dev, docker-compose mounts ./app over this for live editing.)
COPY app/ /var/www/html/

EXPOSE 80
