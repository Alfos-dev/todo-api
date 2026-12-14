#!/usr/bin/env bash
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"

PHP_BIN="${PHP_BIN:-php}"
HOST="${HOST:-127.0.0.1}"
PORT="${PORT:-8000}"

if ! command -v "$PHP_BIN" >/dev/null 2>&1; then
    echo "Erro: PHP não encontrado. Instale o PHP 8.1+ e tente novamente." >&2
    exit 1
fi

if [ ! -f "vendor/autoload.php" ]; then
    echo "Erro: dependências ausentes. Rode 'composer install' ou use o instalador." >&2
    exit 1
fi

if [ ! -d "database" ]; then
    mkdir -p database
fi

echo "To-Do API rodando em http://localhost:${PORT}"
echo "Interface: http://localhost:${PORT}/"
echo "Pressione Ctrl+C para parar."

exec "$PHP_BIN" -S "${HOST}:${PORT}" -t public
