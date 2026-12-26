FROM php:8.3-apache
COPY php.ini /usr/local/etc/php/conf.d/uploads.ini
RUN echo "LimitRequestBody 0" > /etc/apache2/conf-enabled/uploads.conf
