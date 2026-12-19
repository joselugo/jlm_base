#!/bin/bash
# Smoke test del sistema contra la base real, con las reglas de no invasividad (R9):
#  1. Respaldo a archivo de cada tabla del núcleo: writable/smoke/backups/backup_<tabla>_<timestamp>.sql
#  2. Conteo, CHECKSUM y AUTO_INCREMENT antes y después.
#  3. Las pruebas solo crean registros smoke_ y solo borran por ese prefijo (SmokeTrait).
#  4. Red de seguridad: limpieza por prefijo (con WHERE) y restauración exacta de AUTO_INCREMENT.
#  5. files/pdfs/.pdf (Carta de adeudo) se copia antes y se restaura byte por byte después.
#  6. Si una tabla cambia (conteo, checksum o auto_increment), el script termina con error.
#
# Uso: tests/smoke/run.sh [filtro de phpunit] [líneas de salida]
# Variables opcionales: PHP_BIN, MYSQL_BIN (carpeta con mysql y mysqldump).
# La conexión se lee de .env (database.default.hostname/port/database/username/password).
set -u
S="$(cd "$(dirname "$0")" && pwd)"
ROOT="$(cd "$S/../.." && pwd)"
OUT="$ROOT/writable/smoke"; B="$OUT/backups"; mkdir -p "$B"
PHP_BIN="${PHP_BIN:-/c/xampp/php/php.exe}"
D="${MYSQL_BIN:-/c/Program Files/MySQL/MySQL Server 8.0/bin}"
ts=$(date +%Y%m%d_%H%M%S)

envval(){ grep -E "^\s*database\.default\.$1\s*=" "$ROOT/.env" | tail -1 | sed -E 's/^[^=]*=\s*//; s/\s+$//; s/^["'\'']//; s/["'\'']$//'; }
DB_HOST=$(envval hostname); DB_PORT=$(envval port); DB_NAME=$(envval database); DB_USER=$(envval username)
export MYSQL_PWD="$(envval password)"
[ -z "$DB_NAME" ] && { echo "No se encontró database.default.database en .env"; exit 2; }
q(){ "$D/mysql" -h "${DB_HOST:-localhost}" -P "${DB_PORT:-3306}" -u "$DB_USER" "$DB_NAME" -N -e "$1" 2>/dev/null | tr -d '\r'; }

# Base de destino (N138): se imprime y se verifica antes de tocar nada. El arnés NO acepta otra base por
# variables de entorno (N136): el PHP de XAMPP no carga el entorno en $_ENV y el .env gana. Para probar
# otra base se usa un worktree con su propio .env (docs/base/OPERACIONES.md).
MIG=$(q "SELECT COUNT(*) FROM migrations")
{ echo "Base de datos destino: $DB_NAME"; echo "Migraciones aplicadas: ${MIG:-ERR}"; } | tee "$OUT/destino.txt"
[ -z "$MIG" ] && { echo "No se pudo leer migrations en $DB_NAME: aborto sin tocar nada"; exit 2; }

NUCLEO="logsistema loglogin login permiso login_permiso usuarios2 cotizaciones cotizaciones_items facturas operaciones saldos formatos calendar tblconfiguration sucursal productos almacen facturaitems gastos cliente_contactos"

# Punto de extensión (D6): una rama que agrega módulos (p. ej. Eventos) crea tests/smoke/extra.sh con
#   EXTRA_TABLAS="..."      tablas que también se comparan (conteo, CHECKSUM, AUTO_INCREMENT)
#   limpieza_extra(){ ...}  borrado de sus registros smoke_ (siempre con WHERE); corre antes que la del núcleo
# La base no tiene extra.sh: compara solo las 20 tablas del núcleo (cliente_contactos desde F2-1).
EXTRA_TABLAS=""
limpieza_extra(){ :; }
[ -f "$S/extra.sh" ] && . "$S/extra.sh"
echo "Tablas comparadas: $(echo $NUCLEO $EXTRA_TABLAS | wc -w)$([ -f "$S/extra.sh" ] && echo " (con tests/smoke/extra.sh)")"

# Una consulta puede devolver vacío de forma transitoria; se reintenta y, si sigue vacía, se escribe
# "ERR" para que los campos nunca se corran (antes un CHECKSUM vacío dejó sin restaurar un AUTO_INCREMENT).
leer(){ local v; for _ in 1 2 3; do v=$(q "$1" | awk "{print \$$2}"); [ -n "$v" ] && { echo "$v"; return; }; sleep 1; done; echo "ERR"; }
estado(){
  for t in $NUCLEO $EXTRA_TABLAS; do
    n=$(leer "SELECT COUNT(*) FROM $t" 1)
    c=$(leer "CHECKSUM TABLE $t" 2)
    ai=$(leer "SET SESSION information_schema_stats_expiry=0; SELECT IFNULL(AUTO_INCREMENT,'-') FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='$t'" 1)
    echo "$t $n $c $ai"
  done
}

for t in $NUCLEO; do "$D/mysqldump" -h "${DB_HOST:-localhost}" -P "${DB_PORT:-3306}" -u "$DB_USER" "$DB_NAME" "$t" > "$B/backup_${t}_$ts.sql" 2>/dev/null; done
estado > "$OUT/antes.txt"

cd "$ROOT"
# El PDF de cotizaciones se escribe con nombre fijo en public/files/ (defecto R3, F4): si la carpeta
# no existía antes de la corrida, se borra al final.
habia_files=0; [ -e public/files ] && habia_files=1
# Formatos, recibos y reportes de Finanzas escriben PDFs con nombre fijo en files/pdfs/ (defecto R3, F4):
# copia exacta de la carpeta antes de la corrida y restauración después (los que no existían se borran).
PDFS="files/pdfs"; COPIA_PDFS="$B/pdfs_$ts"
mkdir -p "$COPIA_PDFS"; cp -pa "$PDFS/." "$COPIA_PDFS/" 2>/dev/null

filtro=()
[ -n "${1:-}" ] && filtro=(--filter "$1")
env "SMOKE_DB_ESPERADA=$DB_NAME" "database.tests.hostname=${DB_HOST:-localhost}" "database.tests.port=${DB_PORT:-3306}" \
    "database.tests.database=$DB_NAME" "database.tests.username=$DB_USER" "database.tests.password=$MYSQL_PWD" \
    "$PHP_BIN" vendor/bin/phpunit -c "$S/phpunit.xml" "${filtro[@]}" "$S" > "$OUT/ultimo.txt" 2>&1
code=$?
[ $habia_files -eq 0 ] && rm -rf public/files
for f in "$PDFS"/* "$PDFS"/.pdf; do [ -e "$f" ] && [ ! -e "$COPIA_PDFS/$(basename "$f")" ] && rm -f "$f"; done
cp -pa "$COPIA_PDFS/." "$PDFS/" 2>/dev/null

# Red de seguridad (mismo orden y WHERE que SmokeTrait::limpiarSmoke)
P="LIKE 'smoke\\\\_%'"
CLI="SELECT id FROM usuarios2 WHERE nombre $P"; OPE="SELECT id FROM login WHERE username $P"
limpieza_extra
q "DELETE FROM facturaitems WHERE idfactura IN (SELECT id FROM facturas WHERE idcliente IN ($CLI)); DELETE FROM almacen WHERE serial_producto $P; DELETE FROM productos WHERE producto $P;
   DELETE FROM operaciones WHERE idcliente IN ($CLI);
   DELETE FROM saldos WHERE idorigen IN (SELECT id FROM facturas WHERE idcliente IN ($CLI)); DELETE FROM facturas WHERE idcliente IN ($CLI);
   DELETE FROM calendar WHERE title $P; DELETE FROM gastos WHERE descripcion $P; DELETE FROM cotizaciones_items WHERE idcotizacion IN (SELECT id FROM (SELECT id FROM cotizaciones WHERE nombres $P) x);
   DELETE FROM cotizaciones WHERE nombres $P; DELETE FROM logsistema WHERE idcliente IN ($CLI) OR operador IN ($OPE) OR log $P;
   DELETE FROM notas WHERE idcliente IN ($CLI); DELETE FROM documentos WHERE idcliente IN ($CLI); DELETE FROM cliente_contactos WHERE id_cliente IN ($CLI);
   DELETE FROM usuarios2 WHERE nombre $P; DELETE FROM login_permiso WHERE id_usuario IN ($OPE); DELETE FROM login WHERE username $P;
   DELETE FROM sucursal WHERE sucursal $P; DELETE FROM pasarelaotros WHERE pasarela $P;"

# Restaurar AUTO_INCREMENT exacto (MySQL nunca lo baja de MAX(id)+1)
while read -r t n c ai; do
  case "$ai" in
    ''|-) ;;
    ERR) echo "[ERROR] No se pudo leer el AUTO_INCREMENT previo de $t; no se restauró"; ;;
    *) q "ALTER TABLE \`$t\` AUTO_INCREMENT = $ai" ;;
  esac
done < "$OUT/antes.txt"
grep -q " ERR" "$OUT/antes.txt" && echo "[ERROR] La foto de 'antes' tiene lecturas fallidas: $(grep ' ERR' "$OUT/antes.txt" | tr '\n' ';')"
estado > "$OUT/despues.txt"

echo "== Tablas comparadas: tabla | filas antes→después | checksum | auto_increment =="
paste -d' ' "$OUT/antes.txt" "$OUT/despues.txt" | while read -r t n1 c1 a1 _ n2 c2 a2; do
  marca="ok"; { [ "$n1" != "$n2" ] || [ "$c1" != "$c2" ] || [ "$a1" != "$a2" ]; } && marca="CAMBIÓ"
  printf "%-28s %6s→%-6s %-8s %s→%s %s\n" "$t" "$n1" "$n2" "$( [ "$c1" = "$c2" ] && echo igual || echo distinto)" "$a1" "$a2" "$marca"
done | tee "$OUT/comparacion.txt"
cambios=0
grep -q "CAMBIÓ" "$OUT/comparacion.txt" && { echo "[ERROR] Alguna tabla quedó distinta"; cambios=1; }
echo "[respaldo] $B/backup_<tabla>_$ts.sql ($(echo $NUCLEO | wc -w) tablas)"
if diff -rq "$COPIA_PDFS" "$PDFS" >/dev/null 2>&1; then
  echo "[archivos] $PDFS/: $(ls -A "$PDFS" | wc -l) archivos restaurados idénticos"
else
  echo "[ERROR] $PDFS/ quedó distinto:"; diff -rq "$COPIA_PDFS" "$PDFS"; cambios=1
fi

grep -vE "MIB|^\s*$" "$OUT/ultimo.txt" | cut -c1-400 | tail -"${2:-40}"
[ $code -ne 0 ] && exit $code
exit $cambios
