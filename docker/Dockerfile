# =============================================================================
# Heratio — single-image PHP 8.3 + nginx + Laravel container
#
# Mirrors what bin/install does for a metal install, but containerised so the
# whole stack can be brought up with `docker compose up`. Composer + npm
# happen at build time; bin/install (DB schema + seeds + admin + ES indices +
# storage paths) runs at first boot via /docker/init.sh and is idempotent —
# safe to re-run on every container start.
#
# @copyright  Johan Pieterse / Plain Sailing
# @license    AGPL-3.0-or-later
# =============================================================================

FROM php:8.3-fpm-bookworm AS php-base

# --- system deps for Laravel + AtoM-derived schema + ES + IIIF helpers ------
RUN apt-get update && apt-get install -y --no-install-recommends \
        git curl unzip ca-certificates \
        nginx supervisor \
        libxml2-dev libxslt1-dev libzip-dev libpng-dev libjpeg-dev libwebp-dev \
        libfreetype6-dev libonig-dev libicu-dev \
        libpq-dev default-mysql-client \
        ghostscript poppler-utils libimage-exiftool-perl \
        gosu \
    && rm -rf /var/lib/apt/lists/*

# --- Blender for 3D model thumbnails (ahg:3d-derivatives, 3D uploads) ----------
# The official 4.2 LTS build: Debian's Blender 3.4 cannot read glTF files with
# WebP textures. A container has no screen, so /usr/local/bin/blender runs it
# inside a virtual one (Xvfb) with software OpenGL. Adds about 1.3 GB; build
# with --build-arg INSTALL_BLENDER=0 to leave it out (3D items then show the
# builder's grey picture icon instead of a picture of the model).
# Blender publishes this build for x86-64 only, so an arm64 image leaves it out
# and behaves as if built with INSTALL_BLENDER=0.
ARG TARGETARCH
ARG INSTALL_BLENDER=1
ARG BLENDER_VERSION=4.2.5
ARG BLENDER_SHA256=cd28ab8164d88237c0c45a188ef7e4974bcb8c651de15fcbc3635166e584e4b3
RUN if [ "$INSTALL_BLENDER" = "1" ] && [ "${TARGETARCH:-amd64}" = "amd64" ]; then \
      apt-get update && apt-get install -y --no-install-recommends \
          xz-utils xvfb xauth libgl1 libgl1-mesa-dri libegl1 libxi6 libxxf86vm1 \
          libxfixes3 libxrender1 libxkbcommon0 libsm6 libice6 imagemagick \
      && BLENDER_FILE="Blender${BLENDER_VERSION%.*}/blender-${BLENDER_VERSION}-linux-x64.tar.xz" \
      && { curl -fsSL --retry 5 --retry-all-errors --retry-delay 15 -o /tmp/blender.tar.xz "https://download.blender.org/release/${BLENDER_FILE}" \
           || curl -fsSL --retry 3 --retry-all-errors --retry-delay 15 -o /tmp/blender.tar.xz "https://mirrors.ocf.berkeley.edu/blender/release/${BLENDER_FILE}"; } \
      && echo "${BLENDER_SHA256}  /tmp/blender.tar.xz" | sha256sum -c - \
      && tar -xJf /tmp/blender.tar.xz -C /opt && mv /opt/blender-${BLENDER_VERSION}-linux-x64 /opt/blender \
      && rm -f /tmp/blender.tar.xz && rm -rf /var/lib/apt/lists/* \
      && printf '%s\n' '#!/bin/sh' 'if [ -z "$DISPLAY" ]; then exec xvfb-run -a /opt/blender/blender "$@"; fi' 'exec /opt/blender/blender "$@"' > /usr/local/bin/blender \
      && chmod 755 /usr/local/bin/blender; \
    fi

RUN docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
 && docker-php-ext-install -j"$(nproc)" \
        pdo_mysql mysqli mbstring xml xsl zip gd intl bcmath opcache exif \
 # Install the redis extension via mlocati/docker-php-extension-installer
 # instead of `pecl install redis`: the raw pecl download is flaky in CI
 # (intermittent download failures broke docker-publish). The installer is
 # pinned, retried, and resolves a compatible version automatically.
 && curl -sSLf https://github.com/mlocati/docker-php-extension-installer/releases/latest/download/install-php-extensions -o /usr/local/bin/install-php-extensions \
 && chmod +x /usr/local/bin/install-php-extensions \
 # Redis is pinned: 6.4.0 (December 2026) fails to configure here, wanting
 # phpser headers the image does not have. Move the pin up deliberately.
 && install-php-extensions redis-6.3.0

# --- composer + node ---------------------------------------------------------
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
RUN curl -fsSL https://deb.nodesource.com/setup_20.x | bash - \
 && apt-get install -y --no-install-recommends nodejs \
 && rm -rf /var/lib/apt/lists/*

# --- app ---------------------------------------------------------------------
WORKDIR /var/www/heratio

# Copy lockfiles first so subsequent layers cache when only source changes
COPY composer.json composer.lock ./
COPY packages/ ./packages/
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts

COPY package.json package-lock.json* ./
RUN npm ci --silent

# Now the rest of the source
COPY . .
RUN npm run build --silent \
 && composer run-script post-autoload-dump --no-interaction || true \
 && chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true \
 && chmod -R 0775 storage bootstrap/cache 2>/dev/null || true

# www-data's home (/var/www) is root-owned, so `artisan tinker` run as www-data
# failed to make its config folder (ErrorException, logged as a 500). In the
# image itself, so a rebuild cannot lose it.
RUN mkdir -p /var/www/.config/psysh /var/www/.local/share/psysh \
 && chown -R www-data:www-data /var/www/.config /var/www/.local

# --- runtime configs ---------------------------------------------------------
# ── Build-time AI-leak guard ─────────────────────────────────────────────────
# Per feedback_ai_remote_only.md: Heratio is an AI client, never a host.
# This step fails the build if any model weights / AI binaries snuck through
# .dockerignore. The published image is public on ghcr.io; we never want
# to ship model weights inside it (license risk + multi-GB bloat + wrong
# architectural signal).
# Match by model-WEIGHT extension and by genuine AI-runtime/cache directories
# only. A bare '*/models/*' path clause was a false positive: it flagged
# ordinary source dirs named "models" (e.g. ahg-ai-compliance's
# resources/views/models/*.blade.php - an AI model-REGISTRY admin UI, not
# weights), aborting every build. Weight files are caught by extension below;
# real runtime caches by their dotted .cache/* paths.
RUN ! find /var/www/heratio \
        \( -name '*.safetensors' -o -name '*.gguf' -o -name '*.ggml' \
           -o -name '*.pt' -o -name '*.pth' -o -name '*.onnx' \
           -o -name '*.h5' -o -name '*.ckpt' -o -name '*.tflite' \
           -o -path '*/.cache/huggingface/*' -o -path '*/.cache/torch/*' \
           -o -path '*/.cache/ollama/*' -o -path '*/llama.cpp/*' \
           -o -path '*/whisper.cpp/*' \) \
        -not -path '*/node_modules/*' -not -path '*/vendor/*' \
        -type f -print -quit | grep -q .  \
    || (echo "BUILD ABORTED: AI model artifact detected in build context (see .dockerignore in the repo root)" && exit 1)

COPY docker/nginx.conf      /etc/nginx/sites-available/heratio
COPY docker/php-fpm.conf    /usr/local/etc/php-fpm.d/zz-heratio.conf
COPY docker/php.ini         /usr/local/etc/php/conf.d/zz-heratio.ini
COPY docker/supervisord.conf /etc/supervisor/conf.d/heratio.conf
COPY docker/init.sh          /usr/local/bin/heratio-init
COPY docker/entrypoint.sh    /usr/local/bin/heratio-entrypoint

RUN ln -sf /etc/nginx/sites-available/heratio /etc/nginx/sites-enabled/heratio \
 && rm -f /etc/nginx/sites-enabled/default \
 && chmod +x /usr/local/bin/heratio-init /usr/local/bin/heratio-entrypoint

EXPOSE 80
ENTRYPOINT ["/usr/local/bin/heratio-entrypoint"]
CMD ["/usr/bin/supervisord", "-n", "-c", "/etc/supervisor/supervisord.conf"]
