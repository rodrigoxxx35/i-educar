#!/bin/sh
set -eu
: "${SIGED_APP_SECRET:?Configure o segredo da aplicação}"
: "${SIGED_ADMIN_PASSWORD:?Configure a senha administrativa}"
: "${DB_URL:?Configure o PostgreSQL}"
: "${REDIS_URL:?Configure o cache}"
export APP_KEY="base64:$(php -r 'echo base64_encode(hash("sha256", getenv("SIGED_APP_SECRET"), true));')"
export APP_URL="${RENDER_EXTERNAL_URL:-https://localhost}"
export ASSETS_SECURE=true
export APP_DEBUG=false
# Compatibilidade com o código legado, que também utiliza variáveis DB_*.
eval "$(php -r '
  $u = parse_url(getenv("DB_URL"));
  if (!$u || !isset($u["host"], $u["user"], $u["path"])) exit(1);
  foreach (["DB_HOST"=>$u["host"], "DB_PORT"=>$u["port"]??5432, "DB_DATABASE"=>ltrim($u["path"],"/"), "DB_USERNAME"=>rawurldecode($u["user"]), "DB_PASSWORD"=>rawurldecode($u["pass"]??"")] as $k=>$v) echo "export ".$k."=".escapeshellarg((string)$v).PHP_EOL;
')"
php artisan migrate --force
# O marcador só é gravado após concluir a carga inicial.
# Caso a carga seja interrompida, revisar a base antes de repetir.
export PGPASSWORD="$DB_PASSWORD"
psql -v ON_ERROR_STOP=1 -h "$DB_HOST" -p "$DB_PORT" -U "$DB_USERNAME" -d "$DB_DATABASE" -c 'CREATE TABLE IF NOT EXISTS public.siged_bootstrap (id integer primary key);'
if [ "$(psql -At -v ON_ERROR_STOP=1 -h "$DB_HOST" -p "$DB_PORT" -U "$DB_USERNAME" -d "$DB_DATABASE" -c 'SELECT count(*) FROM public.siged_bootstrap WHERE id=1;')" = "0" ]; then
    php artisan db:seed --force
    php artisan admin:password "$SIGED_ADMIN_PASSWORD"
    psql -v ON_ERROR_STOP=1 -h "$DB_HOST" -p "$DB_PORT" -U "$DB_USERNAME" -d "$DB_DATABASE" -c 'INSERT INTO public.siged_bootstrap VALUES (1);'
fi
if [ -n "${SIGED_ADMIN_RESET_PASSWORD:-}" ]; then
    php artisan admin:password --siged-once
fi
unset SIGED_ADMIN_RESET_PASSWORD
unset PGPASSWORD
if [ "${SIGED_DEMO_DATA:-0}" = "1" ]; then
    php artisan siged:demo-bonito --confirm-demo
    php artisan cache:clear
fi
php artisan storage:link --force
chown -R www-data:www-data storage bootstrap/cache
sed -i "s/listen 80 default_server;/listen ${PORT:-10000} default_server;/" /etc/nginx/http.d/ieducar.conf
printf '[www]\nclear_env = no\n' > /usr/local/etc/php-fpm.d/zz-render-env.conf
php-fpm -D
exec nginx -g 'daemon off;'
