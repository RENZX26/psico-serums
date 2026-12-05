#!/bin/sh
# Se ejecuta en cada arranque del contenedor, antes de abrir el sitio.
# La imagen base «incluye» este archivo con «.», así que todo va en un subshell
# para no cambiar el directorio ni las opciones del resto del arranque.
# Todo es idempotente: volver a ejecutarlo no duplica nada.
(
    set -e
    cd /var/www/html

    echo "PSICO SERUMS: aplicando migraciones…"
    php artisan migrate --force

    echo "PSICO SERUMS: cargando contenido base (no duplica)…"
    php artisan db:seed --force

    php artisan optimize
    echo "PSICO SERUMS: listo."
) || { echo "PSICO SERUMS: el arranque falló; revisa los mensajes de arriba."; exit 1; }
