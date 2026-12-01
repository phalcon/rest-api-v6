ARG PHP_VERSION=8.4

FROM php:${PHP_VERSION}-fpm

ARG UID=1000
ARG GID=1000
ARG USER=phalcon
ARG GROUP=phalcon

# This is the folder structure from where compose is run from (root)
COPY resources/docker/config/ /config/

SHELL [ "/bin/bash", "-o", "pipefail", "-c" ]

RUN set -eux \
# Add user and group \
    && getent group "${GROUP}" || groupadd -g "${GID}" "${GROUP}" \
    && id -u "${USER}" &>/dev/null || useradd -l -u "${UID}" -g "${GID}" -d /app "${USER}" \
    && usermod -s /bin/bash "${USER}" \
    && mkdir -p /app /app/public /app/storage /run/nginx /run/supervisor \
    && mv /config/public/index.php /app/public/index.php \
    && chown "${USER}":"${GROUP}" /app \
    && chmod 0770 /app \
    && apt update \
# Install applications \
    && apt install --no-install-recommends --no-install-suggests -q -y \
      ${PHPIZE_DEPS} \
      apt-utils \
      git \
      libonig-dev \
      libtool \
      libxslt1-dev \
      libzip-dev \
      nano \
      nginx \
      ssh \
      supervisor \
      unzip \
      zip \
# Install PIE \
    && curl -fsSL https://github.com/php/pie/releases/latest/download/pie.phar -o /usr/local/bin/pie \
    && chmod +x /usr/local/bin/pie \
# Install base extensions \
    && docker-php-ext-install pdo_mysql xsl zip \
# The PHP 8.6 image does not have mbstring (the older images have it) \
    && if ! php -m | grep -qx mbstring; then docker-php-ext-install mbstring; fi \
# Install the PECL extensions (PIE also enables each extension) \
    && if php -r 'exit(PHP_VERSION_ID < 80600 ? 0 : 1);'; then \
        pie install --no-interaction "igbinary/igbinary:^3.2@RC" \
        && pie install --no-interaction pecl/pcov \
        && pie install --no-interaction phpredis/phpredis --enable-redis-igbinary \
        && pie install --no-interaction xdebug/xdebug; \
    else \
        pie install --no-interaction igbinary/igbinary:dev-master \
        && pie install --no-interaction pecl/pcov:dev-develop \
        && pie install --no-interaction phpredis/phpredis:dev-develop --enable-redis-igbinary \
        && pie install --no-interaction "xdebug/xdebug:^3.6@alpha"; \
    fi \
# Configure PHP-FPM and PHP \
    && mv /usr/local/etc/php/php.ini-production /usr/local/etc/php/php.ini \
    && mv /config/php/fpm-pool.conf /usr/local/etc/php-fpm.d/www.conf \
    && mv /config/php/php.ini /usr/local/etc/php/conf.d/80-custom.ini \
    && sed -i -e "s/group = www-data/group = ${GROUP}/" /usr/local/etc/php-fpm.d/www.conf \
    && sed -i -e "s/listen.group = www-data/listen.group = ${GROUP}/" /usr/local/etc/php-fpm.d/www.conf \
# Configure  nginx \
    && rm -f /etc/nginx/sites-enabled/default \
    && mv /config/nginx/nginx.conf /etc/nginx/nginx.conf \
    && mv /config/nginx/default.conf /etc/nginx/conf.d/default.conf \
    && sed -i -e "s/user             nobody nobody;/user             www-data ${GROUP};/" /etc/nginx/nginx.conf \
# Configure supervisord \
    && mv /config/supervisor/supervisor.conf /etc/supervisor/supervisord.conf \
# Configure bashrc and permissions \
    && echo "" >> /etc/bash.bashrc \
    && cat /config/bashrc >> /etc/bash.bashrc \
    && rm -fR /config \
    && chown -R ${USER}:${GROUP} /app \
    && chgrp -R ${GROUP} /var/log/nginx /run/nginx /run/supervisor \
    && chmod -R 0775 /app /var/log/nginx /run/nginx /run/supervisor \
# Cleanup \
   && apt autoremove --purge -y \
   && apt autoclean -y \
   && apt clean -y \
   && rm -rf /tmp/* /var/tmp/* \
   && find /var/cache/apt/archives /var/lib/apt/lists -not -name lock -type f -delete \
   && find /var/cache -type f -delete \
   && find /var/log -type f -delete

# hadolint ignore=DL3022
COPY --from=composer/composer:2 \
        --chown=${USER}:${GROUP} \
        --chmod=0770 \
        /usr/bin/composer \
        /usr/local/bin/composer

# Configure a healthcheck to validate that everything is up&running
HEALTHCHECK --timeout=10s CMD curl --silent --fail http://127.0.0.1:80/fpm-ping || exit 1

WORKDIR /app

USER ${USER}

EXPOSE 80

# Let supervisord start nginx & php-fpm
CMD ["/usr/bin/supervisord", "-c", "/etc/supervisor/supervisord.conf"]
