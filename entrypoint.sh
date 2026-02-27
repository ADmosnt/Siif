#!/bin/bash
# Este script detendrá la ejecución si algún comando falla
set -e

echo "### Iniciando la configuración del proyecto ###"

# 1. Instalar dependencias si la carpeta 'vendor' no existe
if [ ! -d "vendor" ]; then
    echo "-> Instalando dependencias de Composer..."
    composer install --no-interaction --no-progress
fi

# 2. Instalar dependencias de NPM si la carpeta 'node_modules' no existe
if [ ! -d "node_modules" ]; then
    echo "-> Instalando dependencias de NPM..."
    npm install
fi

# 3. Esperar a que la base de datos esté lista
echo -n "-> Esperando la conexión con la base de datos..."
until mysql -h"db" -u"${DB_USERNAME}" -p"${DB_PASSWORD}" -e "SELECT 1" > /dev/null 2>&1; do
  echo -n "."
  sleep 3
done
echo "-> ¡La base de datos está lista!"

# 4. Verificar si la base de datos está vacía e importar el volcado
TABLE_COUNT=$(mysql -h"db" -u"${DB_USERNAME}" -p"${DB_PASSWORD}" "${DB_DATABASE}" -sN -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '${DB_DATABASE}';")

if [ "$TABLE_COUNT" -eq 0 ]; then
    echo "-> La base de datos está vacía. Importando dump.sql..."
    mysql -h"db" -u"${DB_USERNAME}" -p"${DB_PASSWORD}" "${DB_DATABASE}" < /var/www/html/dump.sql
    echo "-> Importación de la base de datos completada."
else
    echo "-> La base de datos ya tiene tablas. Omitiendo importación."
fi

# 5. Ejecutar migraciones de Laravel y limpiar caché (buena práctica)
echo "-> Ejecutando migraciones y limpiando la caché..."
php artisan config:clear
php artisan cache:clear

# 6. Iniciar los servidores de desarrollo
echo "### Configuración completa. ¡Iniciando los servidores! ###"

# Iniciar npm run dev en segundo plano
npm run dev &

# Iniciar php artisan serve en primer plano (esto mantiene el contenedor activo)
php artisan serve --host=0.0.0.0 --port=8000
