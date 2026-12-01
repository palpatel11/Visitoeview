#!/usr/bin/env bash
# Runs ALL automated tests against throw-away databases and PHP built-in servers.
# Needs: php (pdo_mysql, gd, curl, exif), a running MySQL/MariaDB, optional node (+ `cd tests && npm install`) for the display test.
# Override credentials: TEST_DB_USER / TEST_DB_PASS / DB_HOST
set -e
cd "$(dirname "$0")/.."
export DB_HOST=${DB_HOST:-127.0.0.1} DB_USER=${TEST_DB_USER:-root} DB_PASS=${TEST_DB_PASS:-}
export GUEST_MAX_PHOTOS=4 UPLOADS_PER_HOUR_IP=500 APP_ENV=development
MYSQL="mysql -h$DB_HOST -u$DB_USER ${DB_PASS:+-p$DB_PASS}"
mkdb() { sed "s/visitor_photo_slideshow/$1/g" database/visitor_photo_slideshow.sql | $MYSQL; }
echo "== Preparing throw-away databases =="
mkdb vps_test; mkdb vps_test_rate; mkdb vps_test_display; mkdb vps_test_smoke
$MYSQL vps_test_display -e "UPDATE site_settings SET setting_value='3' WHERE setting_key='display_seconds'; DELETE FROM guests;"
echo "== 1/4 Unit tests =="; DB_NAME=vps_test php tests/unit.php
echo "== 2/4 Integration tests (real HTTP, real database, parallel uploads) =="
export DB_NAME=vps_test
PHP_CLI_SERVER_WORKERS=8 php -S 127.0.0.1:8081 -t . >/tmp/vps_srv1.log 2>&1 & S1=$!
DB_NAME=vps_test_rate UPLOADS_PER_HOUR_IP=3 PHP_CLI_SERVER_WORKERS=2 php -S 127.0.0.1:8082 -t . >/tmp/vps_srv2.log 2>&1 & S2=$!
DB_NAME=vps_test_display GUEST_MAX_PHOTOS=30 PHP_CLI_SERVER_WORKERS=4 php -S 127.0.0.1:8083 -t . >/tmp/vps_srv3.log 2>&1 & S3=$!
trap "kill $S1 $S2 $S3 2>/dev/null; rm -f uploads/guests/2*.jpg" EXIT
sleep 1.5
php tests/integration.php http://127.0.0.1:8081 http://127.0.0.1:8082
echo "== 3/4 Smoke test of every page (public, admin, visitor accounts) =="
DB_NAME=vps_test_smoke GUEST_MAX_PHOTOS=30 PHP_CLI_SERVER_WORKERS=2 php -S 127.0.0.1:8084 -t . >/tmp/vps_srv4.log 2>&1 & S4=$!
sleep 1; php tests/smoke.php http://127.0.0.1:8084; kill $S4 2>/dev/null
if command -v node >/dev/null && [ -d tests/node_modules ]; then
  echo "== 4/4 Display screen logic (jsdom) =="; node tests/display.test.js http://127.0.0.1:8083
else echo "== 4/4 Display test skipped (run: cd tests && npm install) =="; fi
