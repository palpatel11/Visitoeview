#!/usr/bin/env bash
# Runs unit + integration tests against a throw-away database and PHP built-in servers.
# Needs: php (pdo_mysql, gd, curl), mysql/mariadb client + server running. Override creds with TEST_DB_USER / TEST_DB_PASS.
set -e
cd "$(dirname "$0")/.."
export DB_HOST=${DB_HOST:-127.0.0.1} DB_NAME=vps_test DB_USER=${TEST_DB_USER:-root} DB_PASS=${TEST_DB_PASS:-}
export GUEST_MAX_PHOTOS=4 UPLOADS_PER_HOUR_IP=500 APP_ENV=development
MYSQL="mysql -h$DB_HOST -u$DB_USER ${DB_PASS:+-p$DB_PASS}"
echo "== Preparing test database vps_test =="
sed 's/visitor_photo_slideshow/vps_test/g' database/visitor_photo_slideshow.sql | $MYSQL
sed 's/visitor_photo_slideshow/vps_test_rate/g' database/visitor_photo_slideshow.sql | $MYSQL   # separate DB so the rate-limit server starts with an empty quota
echo "== Unit tests =="; php tests/unit.php
echo "== Integration tests =="
PHP_CLI_SERVER_WORKERS=8 php -S 127.0.0.1:8081 -t . >/tmp/vps_srv1.log 2>&1 & S1=$!
DB_NAME=vps_test_rate UPLOADS_PER_HOUR_IP=3 PHP_CLI_SERVER_WORKERS=2 php -S 127.0.0.1:8082 -t . >/tmp/vps_srv2.log 2>&1 & S2=$!
trap "kill $S1 $S2 2>/dev/null; rm -f uploads/guests/2*.jpg" EXIT
sleep 1
php tests/integration.php http://127.0.0.1:8081 http://127.0.0.1:8082
