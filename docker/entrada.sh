#!/bin/sh
# Espera a la base de datos, prepara las tablas y arranca Apache.
set -eu
intento=1
until php bin/instalar.php ${INSTALAR_OPCIONES:-}; do
  if [ "$intento" -ge 15 ]; then
    echo "No se pudo preparar la base de datos. Revisa las variables DB_*." >&2
    exit 1
  fi
  intento=$((intento + 1))
  sleep 3
done
# La clave inicial del gerente no hace falta después de instalar.
unset ADMIN_PASSWORD
exec apache2-foreground
