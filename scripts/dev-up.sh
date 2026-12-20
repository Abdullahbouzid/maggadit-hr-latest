#!/usr/bin/env bash
# Boots the local dev stack (PHP + MariaDB + Laravel) after a sandbox reset.
# Only /workspace survives resets, so MariaDB data lives in .runtime/mysql.
set -u

cd "$(dirname "$0")/.."

if ! command -v php >/dev/null 2>&1; then
  sudo apt-get update -qq
  sudo DEBIAN_FRONTEND=noninteractive apt-get install -y -qq \
    php-cli php-mbstring php-xml php-curl php-zip php-bcmath php-mysql php-intl php-gd php-sqlite3 \
    mariadb-server unzip
fi

mkdir -p .runtime/mysql .runtime/logs storage/logs

if [ ! -d .runtime/mysql/mysql ]; then
  sudo mariadb-install-db --user=mysql --datadir="$PWD/.runtime/mysql" --auth-root-authentication-method=normal > .runtime/logs/initdb.log 2>&1
  sudo chown -R mysql:mysql .runtime/mysql
fi

if ! sudo mariadb --socket=/tmp/mysqld.sock -e "SELECT 1" >/dev/null 2>&1; then
  sudo -u mysql /usr/sbin/mariadbd \
    --datadir="$PWD/.runtime/mysql" --socket=/tmp/mysqld.sock --port=3306 \
    --bind-address=127.0.0.1 --skip-log-bin > .runtime/logs/mariadb.log 2>&1 &
  for _ in $(seq 1 30); do
    sudo mariadb --socket=/tmp/mysqld.sock -e "SELECT 1" >/dev/null 2>&1 && break
    sleep 1
  done
fi

sudo mariadb --socket=/tmp/mysqld.sock -e "
  CREATE DATABASE IF NOT EXISTS maggadit_hr CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  CREATE USER IF NOT EXISTS 'maggadit'@'127.0.0.1' IDENTIFIED BY 'maggadit_dev_2026';
  CREATE USER IF NOT EXISTS 'maggadit'@'localhost' IDENTIFIED BY 'maggadit_dev_2026';
  GRANT ALL PRIVILEGES ON maggadit_hr.* TO 'maggadit'@'127.0.0.1';
  GRANT ALL PRIVILEGES ON maggadit_hr.* TO 'maggadit'@'localhost';
  FLUSH PRIVILEGES;"

php artisan migrate --force

if ! php artisan tinker --execute='exit(App\Models\User::count() > 0 ? 0 : 1);' >/dev/null 2>&1; then
  php artisan db:seed --force
fi

if ! pgrep -f "artisan serve --host=0.0.0.0 --port=12000" >/dev/null 2>&1; then
  nohup php artisan serve --host=0.0.0.0 --port=12000 > storage/logs/serve.log 2>&1 &
fi

echo "Maggadit Attendance ready on http://127.0.0.1:12000 (admin@maggadit.ly / password)"
