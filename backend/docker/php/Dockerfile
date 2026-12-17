FROM php:8.3-cli-alpine

RUN apk add --no-cache \
    bash \
    git \
    icu-dev \
    libpq-dev \
    postgresql-dev \
    python3 \
    py3-pip \
    unzip \
    $PHPIZE_DEPS \
    && docker-php-ext-install pdo pdo_pgsql intl \
    && apk del $PHPIZE_DEPS

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Pinned parser runtime (tree-sitter). Installed at build time for deterministic behavior.
COPY parser/requirements.txt /tmp/parser-requirements.txt
RUN python3 -m venv /opt/parser-venv \
    && /opt/parser-venv/bin/pip install --no-cache-dir --upgrade pip \
    && /opt/parser-venv/bin/pip install --no-cache-dir -r /tmp/parser-requirements.txt \
    && rm -f /tmp/parser-requirements.txt

WORKDIR /app
