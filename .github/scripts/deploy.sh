#!/usr/bin/env bash
# Se ejecuta EN EL SERVIDOR, enviado por .github/workflows/deploy.yml. Uso: deploy.sh RUTA COMMIT
#
# Si falla antes de cerrar la web, no ha cambiado nada. Si falla después, la web se queda en mantenimiento
# a propósito: mejor eso que código nuevo con una base antigua. Al arreglarlo: php artisan up
#
# Si la web ya estaba cerrada a mano (php artisan down --secret=…), sigue cerrada al terminar y con el mismo token.
set -euo pipefail

# ¿La cerró una persona? El cierre de este script se reconoce por no tener token y llevar --retry=60: si un
# despliegue falló y dejó la web cerrada, el siguiente la vuelve a abrir. En la duda, se queda cerrada.
closed_by_hand() {
    [ -f storage/framework/down ] || return 1
    php -r '$d = json_decode((string) file_get_contents("storage/framework/down"), true); exit(is_array($d) && empty($d["secret"]) && ($d["retry"] ?? null) == 60 ? 1 : 0);'
}

main() {
    cd "$1"
    local commit="$2"

    # --- Comprobaciones, con la web abierta ---
    php -r 'exit(PHP_VERSION_ID >= 80400 ? 0 : 1);' || { echo "La consola no usa PHP 8.4"; exit 1; }
    [ -f .env ] || { echo "No hay .env en $1"; exit 1; }
    [ -f public/build-new/manifest.json ] || { echo "No ha llegado el frontend"; exit 1; }
    [ "$(git branch --show-current)" = main ] || { echo "El servidor no está en la rama main"; exit 1; }
    [ -z "$(git status --porcelain --untracked-files=no)" ] || { echo "Hay archivos cambiados a mano:"; git status --short --untracked-files=no; exit 1; }

    git fetch --quiet origin main
    git merge-base --is-ancestor HEAD "$commit" || { echo "El servidor tiene commits que no están en main"; exit 1; }

    # --- Web cerrada ---
    local keep_closed=false
    if closed_by_hand; then keep_closed=true; else php artisan down --retry=60; fi
    git merge --ff-only --quiet "$commit"
    composer install --no-dev --optimize-autoloader --no-interaction --no-progress
    php artisan optimize:clear

    rm -rf public/build-old
    if [ -d public/build ]; then mv public/build public/build-old; fi
    mv public/build-new public/build
    rm -f public/hot

    # Copia de la base solo si hay migraciones nuevas
    local pending
    pending="$(php artisan migrate:status --pending || true)"
    if [[ "$pending" == *Pending* ]]; then
        php artisan backup:run --only-db --disable-notifications
        php artisan migrate --force
    fi

    php artisan optimize
    php artisan queue:restart
    if [ "$keep_closed" = true ]; then
        echo "Desplegado $commit. La web ya estaba en mantenimiento: sigue cerrada, con el mismo token"
    else
        php artisan up
        echo "Desplegado $commit"
    fi
}

# En una función: bash la lee entera antes de empezar, y ningún comando se come el resto del script
main "$@" < /dev/null
exit
