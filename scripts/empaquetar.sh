#!/usr/bin/env bash
# =============================================================================
#  Arma el paquete de entrega a partir del último commit:
#    BienesPatrimoniales-Windows.zip   instalador para UNA PC con Windows (sin internet)
#  (Este sistema es solo local: no hay paquete de servidor ni Docker.)
#
#  Uso (en Git Bash, desde la carpeta del proyecto):
#     bash scripts/empaquetar.sh [CARPETA_SALIDA]
#  Requiere: ../sigi-runtime (PHP y PostgreSQL portables).
# =============================================================================
set -euo pipefail
PROY="$(cd "$(dirname "$0")/.." && pwd -W)"   # ruta estilo C:/... para git y php nativos
RT="${SIGI_RUNTIME:-$PROY/../sigi-runtime}"
SALIDA="${1:-$PROY/../BienesPatrimoniales-entrega}"
PHP="$RT/php/php.exe"
COMPOSER="$RT/composer.phar"

[[ -z "$(git -C "$PROY" status --porcelain)" ]] || { echo "Hay cambios sin commit; haga commit antes de empaquetar."; exit 1; }

rm -rf "$SALIDA" && mkdir -p "$SALIDA"
SALIDA="$(cd "$SALIDA" && pwd -W)"

echo "==> Compilando la interfaz"
(cd "$PROY" && npx vite build >/dev/null)

W="$SALIDA/BienesPatrimoniales"
mkdir -p "$W/app" "$W/runtime" "$W/datos"
git -C "$PROY" archive HEAD | tar -x -C "$W/app"
cp -r "$PROY/public/build" "$W/app/public/build"
(cd "$W/app" && "$PHP" "$COMPOSER" install --no-dev --optimize-autoloader --no-interaction --no-progress -q)
cp -r "$W/app/instalador/windows/." "$W/"
# Windows necesita fin de línea CRLF en .bat/.ps1/.txt
find "$W" -maxdepth 2 \( -name '*.bat' -o -name '*.ps1' -o -name '*.txt' \) -not -path '*/runtime/*' -exec sed -i 's/\r*$/\r/' {} +
rm -rf "$W/app/tests" "$W/app/instalador" "$W/app/AGENTS.md" "$W/app/scripts"

echo "==> Copiando PHP y PostgreSQL portables (sin pgAdmin ni documentación)"
mkdir -p "$W/runtime/php" "$W/runtime/pgsql"
(cd "$RT/php" && tar -c --exclude=dev --exclude=extras --exclude='php8embed.lib' --exclude='phpdbg.exe' --exclude='php8phpdbg.dll' --exclude='php.ini' --exclude='php.ini-*' .) | tar -x -C "$W/runtime/php"
sed -E "s#^extension_dir *=.*#extension_dir = \"__PHP_DIR__/ext\"#" "$RT/php/php.ini" > "$W/runtime/php/php.ini.plantilla"
cp -r "$RT/pgsql/bin" "$RT/pgsql/lib" "$RT/pgsql/share" "$W/runtime/pgsql/"
for dll in vcruntime140.dll vcruntime140_1.dll msvcp140.dll; do
    cp "/c/Windows/System32/$dll" "$W/runtime/php/" && cp "/c/Windows/System32/$dll" "$W/runtime/pgsql/bin/"
done

echo "==> Comprimiendo"
python - "$SALIDA" <<'PY'
import os, sys, zipfile
salida = sys.argv[1]
raiz = os.path.join(salida, "BienesPatrimoniales")
zipn = "BienesPatrimoniales-Windows.zip"
with zipfile.ZipFile(os.path.join(salida, zipn), "w", zipfile.ZIP_DEFLATED, compresslevel=6) as z:
    for d, _, archivos in os.walk(raiz):
        for a in archivos:
            ruta = os.path.join(d, a)
            z.write(ruta, os.path.relpath(ruta, salida))
print(f"{zipn}: {os.path.getsize(os.path.join(salida, zipn)) / 1e6:.0f} MB")
PY
