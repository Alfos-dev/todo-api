#!/usr/bin/env bash
set -euo pipefail

REPO="Alfos-dev/todo-api"
ASSET="todo-api.tar.gz"
CHECKSUM="${ASSET}.sha256"

VERSION="${TODO_API_VERSION:-latest}"
INSTALL_DIR="${TODO_API_DIR:-$HOME/todo-api}"
HOST="${HOST:-127.0.0.1}"
PORT="${PORT:-8000}"
PHP_BIN="${PHP_BIN:-php}"
START_AFTER=1

usage() {
    cat <<'EOF'
Instala e inicia a To-Do API.

Uso:
  install.sh [opções]

Opções:
  --version <tag>   Versão para instalar (padrão: latest; ex.: v1.0.0)
  --dir <caminho>   Diretório de instalação (padrão: ~/todo-api)
  --host <host>     Host do servidor (padrão: 127.0.0.1)
  --port <porta>    Porta do servidor (padrão: 8000)
  --no-start        Apenas instala, sem iniciar o servidor
  -h, --help        Mostra esta ajuda

Variáveis de ambiente:
  TODO_API_VERSION  Equivalente a --version
  TODO_API_DIR      Equivalente a --dir
  PORT              Equivalente a --port
  HOST              Equivalente a --host
  PHP_BIN           Executável do PHP (padrão: php)
EOF
}

fail() {
    echo "Erro: $*" >&2
    exit 1
}

need_cmd() {
    command -v "$1" >/dev/null 2>&1 || fail "comando '$1' não encontrado. Instale-o e tente novamente."
}

while [ "$#" -gt 0 ]; do
    case "$1" in
        --version)
            [ "$#" -ge 2 ] || fail "--version exige um valor"
            VERSION="$2"
            shift 2
            ;;
        --version=*)
            VERSION="${1#*=}"
            shift
            ;;
        --dir)
            [ "$#" -ge 2 ] || fail "--dir exige um valor"
            INSTALL_DIR="$2"
            shift 2
            ;;
        --dir=*)
            INSTALL_DIR="${1#*=}"
            shift
            ;;
        --host)
            [ "$#" -ge 2 ] || fail "--host exige um valor"
            HOST="$2"
            shift 2
            ;;
        --host=*)
            HOST="${1#*=}"
            shift
            ;;
        --port)
            [ "$#" -ge 2 ] || fail "--port exige um valor"
            PORT="$2"
            shift 2
            ;;
        --port=*)
            PORT="${1#*=}"
            shift
            ;;
        --no-start)
            START_AFTER=0
            shift
            ;;
        -h|--help)
            usage
            exit 0
            ;;
        *)
            fail "opção desconhecida: $1 (use --help para ver as opções)"
            ;;
    esac
done

need_cmd curl
need_cmd tar
need_cmd awk
need_cmd "$PHP_BIN"

[ -n "$INSTALL_DIR" ] || fail "o diretório de instalação não pode ser vazio"
[ -n "$PORT" ] || fail "a porta não pode ser vazia"

if [ -e "$INSTALL_DIR" ] && [ ! -d "$INSTALL_DIR" ]; then
    fail "'$INSTALL_DIR' existe e não é um diretório"
fi

if ! "$PHP_BIN" -r 'exit(PHP_VERSION_ID >= 80100 ? 0 : 1);'; then
    php_version="$("$PHP_BIN" -r 'echo PHP_VERSION;' 2>/dev/null || echo 'desconhecida')"
    fail "é necessário PHP 8.1 ou superior (encontrado: ${php_version})"
fi

for ext in pdo_sqlite mbstring json; do
    if ! "$PHP_BIN" -r "exit(extension_loaded('${ext}') ? 0 : 1);"; then
        fail "a extensão PHP '${ext}' é obrigatória"
    fi
done

if command -v sha256sum >/dev/null 2>&1; then
    SHA_CMD="sha256sum"
elif command -v shasum >/dev/null 2>&1; then
    SHA_CMD="shasum"
else
    fail "é necessário 'sha256sum' ou 'shasum' para validar o download"
fi

if [ -n "${TODO_API_BASE_URL:-}" ]; then
    BASE_URL="$TODO_API_BASE_URL"
elif [ "$VERSION" = "latest" ]; then
    BASE_URL="https://github.com/${REPO}/releases/latest/download"
else
    case "$VERSION" in
        v*) ;;
        *) VERSION="v${VERSION}" ;;
    esac
    BASE_URL="https://github.com/${REPO}/releases/download/${VERSION}"
fi

TMP_DIR="$(mktemp -d "${TMPDIR:-/tmp}/todo-api.XXXXXX")"
cleanup() {
    rm -rf "$TMP_DIR"
}
trap cleanup EXIT

echo "Baixando To-Do API (${VERSION})..."
curl -fsSL --retry 3 --connect-timeout 15 \
    -o "$TMP_DIR/$ASSET" "${BASE_URL}/${ASSET}" \
    || fail "não foi possível baixar ${BASE_URL}/${ASSET}"

curl -fsSL --retry 3 --connect-timeout 15 \
    -o "$TMP_DIR/$CHECKSUM" "${BASE_URL}/${CHECKSUM}" \
    || fail "não foi possível baixar ${BASE_URL}/${CHECKSUM}"

read -r expected_hash _ < "$TMP_DIR/$CHECKSUM" || true
[ -n "${expected_hash:-}" ] || fail "arquivo de checksum inválido"

if [ "$SHA_CMD" = "sha256sum" ]; then
    actual_hash="$(sha256sum "$TMP_DIR/$ASSET" | awk '{print $1}')"
else
    actual_hash="$(shasum -a 256 "$TMP_DIR/$ASSET" | awk '{print $1}')"
fi

if [ "$actual_hash" != "$expected_hash" ]; then
    fail "checksum não corresponde ao arquivo baixado"
fi

tar -tzf "$TMP_DIR/$ASSET" >/dev/null 2>&1 || fail "pacote baixado não é um tar.gz válido"
if ! tar -tzf "$TMP_DIR/$ASSET" | grep 'public/index.php' >/dev/null; then
    fail "pacote baixado não contém a aplicação"
fi

mkdir -p "$INSTALL_DIR"
tar -xzf "$TMP_DIR/$ASSET" -C "$INSTALL_DIR"
chmod +x "$INSTALL_DIR/start.sh" 2>/dev/null || true
if [ -f "$INSTALL_DIR/install.sh" ]; then
    chmod +x "$INSTALL_DIR/install.sh" 2>/dev/null || true
fi

echo "To-Do API instalado em: $INSTALL_DIR"

export HOST PORT PHP_BIN

if [ "$START_AFTER" -eq 1 ]; then
    echo "Iniciando o servidor..."
    exec "$INSTALL_DIR/start.sh"
fi

echo "Para iniciar depois:"
echo "  \"$INSTALL_DIR/start.sh\""
