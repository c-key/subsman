# Test server with Apache as on shared hosting. Not meant for operation.
FROM php:8.5-apache@sha256:482f5e761acf3dae9115046094165205ec33f6492de9d0f1fc714a634f2b2d5e
RUN a2enmod rewrite headers && a2dismod status && a2dissite 000-default && a2disconf other-vhosts-access-log && : > /etc/apache2/ports.conf
COPY subsman.conf /etc/apache2/conf-enabled/
