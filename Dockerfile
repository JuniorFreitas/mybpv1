# MyBP — runtime lean (php-nginx); Composer e Node só nos stages builder
# Mantém entrypoint .deploy/scripts/start-phpnginx (Horizon/schedule/migrate).
#
# Build local (imagens da base já tagueadas). O segredo frontend_env é o arquivo
# com as VITE_* (.env local, .env.prod ou .env.homol); só chaves públicas
# entram no bundle (scripts/load-frontend-env.mjs):
#   docker build --secret id=frontend_env,src=.env -t mybp:local .
# Com args:
#   docker build \
#     --build-arg BASE_IMAGE=php-nginx:8.5-mybp \
#     --build-arg COMPOSER_IMAGE=php-nginx:8.5-composer \
#     --secret id=frontend_env,src=.env \
#     -t mybp:local .

ARG COMPOSER_IMAGE=juniorfreitas/php-nginx:8.5-composer
ARG BASE_IMAGE=juniorfreitas/php-nginx:8.5
ARG NODE_IMAGE=node:24-alpine

# -----------------------------------------------------------------------------
# vendor — composer install (não entra no runtime)
# -----------------------------------------------------------------------------
FROM ${COMPOSER_IMAGE} AS vendor

USER root
WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install \
        --ignore-platform-reqs \
        --no-dev \
        --prefer-dist \
        --no-scripts \
        --no-interaction \
        --no-progress \
    && chown -R 101:101 /app/vendor

# -----------------------------------------------------------------------------
# assets — build do Vite (Node e node_modules não entram no runtime)
# A saída é estática, então roda na plataforma de quem constrói (sem emulação).
# -----------------------------------------------------------------------------
FROM --platform=$BUILDPLATFORM ${NODE_IMAGE} AS assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY vite.config.js ./
COPY scripts ./scripts
COPY resources ./resources

# Mudar o segredo não invalida o cache; o hash do arquivo sim.
ARG FRONTEND_ENV_HASH=
RUN --mount=type=secret,id=frontend_env,required=true \
    echo "frontend env: ${FRONTEND_ENV_HASH}" \
    && FRONTEND_ENV_FILE=/run/secrets/frontend_env \
       npx --no-install dotenv -e /run/secrets/frontend_env -- npm run production \
    && { ! grep -qE '^VITE_(PUSHER|REVERB)_APP_KEY="?[A-Za-z0-9]' /run/secrets/frontend_env \
         || grep -qE 'broadcaster:"(pusher|reverb)"' public/js/legacy-globals.js \
         || { echo "Chave de broadcasting definida, mas o Echo ficou fora do bundle" >&2; exit 1; }; } \
    && mkdir -p public/css

# -----------------------------------------------------------------------------
# source — código da app sem o que só serve ao build do frontend. Remover aqui
# (e não no runtime) para os arquivos não ficarem numa camada da imagem final.
# -----------------------------------------------------------------------------
FROM ${BASE_IMAGE} AS source

USER root
COPY . /src/
RUN rm -rf /src/resources/js /src/resources/template

# -----------------------------------------------------------------------------
# runtime — imagem da app (sem Composer)
# -----------------------------------------------------------------------------
FROM ${BASE_IMAGE}

USER root
WORKDIR /usr/share/nginx/html

# Vhost e hardening FPM/PHP no build (sem mutar /etc no start como root)
COPY .deploy/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY .deploy/php/fpm-pool.d/zz-cve-2026-115560.conf /etc/php-fpm.d/zz-cve-2026-115560.conf
COPY .deploy/php/fpm-pool.d/zz-mybp-fpm-harden.conf /etc/php-fpm.d/zz-mybp-fpm-harden.conf
COPY .deploy/php/php.ini-production /etc/php.ini

COPY --from=source --chown=101:101 /src/ /usr/share/nginx/html/
COPY --from=vendor --chown=101:101 /app/vendor /usr/share/nginx/html/vendor
COPY --from=assets --chown=101:101 /app/public/build /usr/share/nginx/html/public/build
COPY --from=assets --chown=101:101 /app/public/js /usr/share/nginx/html/public/js
COPY --from=assets --chown=101:101 /app/public/css /usr/share/nginx/html/public/css
COPY --chown=101:101 .deploy/scripts/start-phpnginx /start-app.sh

RUN sed -i 's/\r$//' /start-app.sh /usr/share/nginx/html/.deploy/scripts/start-phpnginx \
    && chmod 755 /start-app.sh /usr/share/nginx/html/.deploy/scripts/start-phpnginx \
    && rm -f bootstrap/cache/packages.php bootstrap/cache/services.php \
    && mkdir -p \
        bootstrap/cache \
        storage/app/public \
        storage/framework/cache \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        /var/lib/php/session \
        /var/lib/php/wsdlcache \
        /var/lib/php/opcache \
        /run/php-fpm \
    && APP_ENV=production php artisan package:discover --ansi \
    && APP_ENV=production php artisan horizon:publish \
    && chown -R 101:101 \
        bootstrap/cache \
        storage \
        /var/lib/php \
        /run/php-fpm \
        /var/cache/nginx \
    && chmod -R ug+rwX bootstrap/cache storage \
    && setcap 'cap_net_bind_service=+ep' /usr/sbin/nginx \
    && nginx -t \
    && rm -f /var/cache/nginx/nginx.pid \
    && chown -R 101:101 /var/cache/nginx

USER 101:101

# Alinhado à TD de produção (mybp-prod) + Traefik: containerPort 80
EXPOSE 80

CMD ["/start-app.sh"]
