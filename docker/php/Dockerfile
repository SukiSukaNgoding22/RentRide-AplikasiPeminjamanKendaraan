FROM php:8.3-fpm

ARG UID=1000
ARG GID=1000

# Install system dependencies & PHP extensions required by Laravel 12 + image processing
RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    curl \
    unzip \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libwebp-dev \
    libonig-dev \
    libxml2-dev \
    libzip-dev \
    libicu-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) \
        pdo_mysql \
        mbstring \
        exif \
        pcntl \
        bcmath \
        gd \
        zip \
        intl \
        opcache \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Install Node.js 22 LTS for Tailwind CSS & Vite asset builds
RUN curl -fsSL https://deb.nodesource.com/setup_22.x | bash - \
    && apt-get install -y --no-install-recommends nodejs \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Install Composer 2
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Align www-data UID/GID with host user to avoid file permission issues on Linux/WSL2
RUN if [ "${GID}" -ne 0 ] && ! getent group "${GID}" >/dev/null; then \
        groupmod -g "${GID}" www-data; \
    fi \
    && if [ "${UID}" -ne 0 ] && ! id -u "${UID}" >/dev/null 2>&1; then \
        usermod -u "${UID}" www-data; \
    fi \
    && mkdir -p /var/www/html \
    && chown -R www-data:www-data /var/www /var/www/html

WORKDIR /var/www/html

USER www-data

EXPOSE 9000 5173

CMD ["php-fpm"]
