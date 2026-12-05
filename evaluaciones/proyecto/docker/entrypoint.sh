#!/bin/sh
# Espera a la base y, si está vacía, carga cafeteria.sql, catalogo.sql y los
# usuarios de prueba con pedidos de ejemplo. Luego arranca Apache.
set -e
cd /var/www/html
DB_HOST="${DB_HOST:-db}"; DB_PORT="${DB_PORT:-3306}"; DB_NAME="${DB_NAME:-cafeteria}"
DB_USER="${DB_USER:-root}"; DB_PASS="${DB_PASS:-}"
export DB_HOST DB_PORT DB_NAME DB_USER DB_PASS

sql() { mariadb --skip-ssl --default-character-set=utf8mb4 -h"$DB_HOST" -P"$DB_PORT" -u"$DB_USER" -p"$DB_PASS" "$@"; }

intentos=0
until sql -e "SELECT 1" >/dev/null 2>&1; do
  intentos=$((intentos + 1))
  if [ "$intentos" -ge 60 ]; then echo "La base de datos no responde en $DB_HOST:$DB_PORT" >&2; exit 1; fi
  echo "Esperando la base de datos ($intentos)..."; sleep 2
done

if ! sql "$DB_NAME" -e "SELECT 1 FROM rol LIMIT 1" >/dev/null 2>&1; then
  echo "Base vacía: cargando el esquema, el catálogo y los usuarios de prueba"
  # La base ya existe en el servicio: se le pone el juego de caracteres de
  # cafeteria.sql y se quitan CREATE DATABASE y USE
  sql -e "ALTER DATABASE \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
  sed -e '/^CREATE DATABASE/d' -e '/^USE /d' sql/cafeteria.sql | sql "$DB_NAME"
  sed -e '/^USE /d' sql/catalogo.sql | sql "$DB_NAME"
  php sql/seed.php --demo
fi

exec "$@"
