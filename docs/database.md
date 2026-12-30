# Database setup

The application runs on SQLite out of the box and on MySQL 8 or
MariaDB 10.6+ without code changes. SQLite is handy for a quick local
run; MySQL/MariaDB is the better choice once real orders, several
vendors, or concurrent checkout traffic are involved, because row
locking (`lockForUpdate` during checkout) is enforced properly there.

All commands below assume Ubuntu (including WSL2 Ubuntu) with PHP and
the `pdo_mysql` extension already installed. Check the extension with:

```bash
php -m | grep pdo_mysql
```

## Option A: SQLite (default)

```bash
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
```

## Option B: MySQL / MariaDB

### 1. Install the server

MySQL:

```bash
sudo apt update
sudo apt install mysql-server
sudo service mysql start
```

MariaDB (a drop-in replacement; either one works):

```bash
sudo apt update
sudo apt install mariadb-server
sudo service mariadb start
```

On WSL2 there is no systemd by default in older setups, so use
`sudo service ... start` as above instead of `systemctl`. The server
does not restart automatically when WSL restarts; start it again with
the same command whenever connections are refused.

### 2. Create the database and a dedicated user

Log in as the database administrator (on a fresh Ubuntu install this
uses socket authentication, so `sudo` is enough):

```bash
sudo mysql
```

Then run, replacing `change-me` with a strong password of your own:

```sql
CREATE DATABASE shop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'shop'@'127.0.0.1' IDENTIFIED BY 'change-me';
CREATE USER 'shop'@'localhost' IDENTIFIED BY 'change-me';
GRANT ALL PRIVILEGES ON shop.* TO 'shop'@'127.0.0.1';
GRANT ALL PRIVILEGES ON shop.* TO 'shop'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

The application user only has rights on the `shop` database — never
point the application at the `root` account. Both host entries are
created because PHP may connect over TCP (`127.0.0.1`) or through the
Unix socket (`localhost`) depending on configuration.

If the test suite should also run against MySQL, create a second
database the same way and grant the same user access to it:

```sql
CREATE DATABASE shop_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON shop_testing.* TO 'shop'@'127.0.0.1';
GRANT ALL PRIVILEGES ON shop_testing.* TO 'shop'@'localhost';
```

### 3. Point `.env` at MySQL

In `.env`, replace the SQLite lines with:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=shop
DB_USERNAME=shop
DB_PASSWORD=change-me
DB_CHARSET=utf8mb4
DB_COLLATION=utf8mb4_unicode_ci
```

Use `DB_CONNECTION=mariadb` instead when the server is MariaDB; both
connections are defined in `config/database.php` with strict mode on
and `utf8mb4` as the default charset. Keep the real password only in
`.env` — that file is not committed.

### 4. Migrate and seed

```bash
php artisan config:clear
php artisan migrate --seed
```

### 5. Verify

```bash
php artisan migrate:status
php artisan tinker --execute="echo DB::connection()->getPdo()->getAttribute(PDO::ATTR_SERVER_VERSION), PHP_EOL;"
php artisan test
```

The test suite uses an in-memory SQLite database by default (see
`phpunit.xml`), so it passes with or without a MySQL server. To run
the same suite against MySQL, use the bundled `phpunit.mysql.xml`,
which forces the connection to the `shop_testing` database created
above — tests refresh the schema, so they must never point at the
development `shop` database:

```bash
DB_USERNAME=shop DB_PASSWORD=change-me vendor/bin/phpunit -c phpunit.mysql.xml
```

`DB_HOST` and `DB_PORT` can be overridden the same way when the
server is not on `127.0.0.1:3306`.

## Backups

Dump the database to a timestamped file:

```bash
mysqldump -h 127.0.0.1 -u shop -p shop > shop-$(date +%F-%H%M).sql
```

Restore it into an empty database:

```bash
mysql -h 127.0.0.1 -u shop -p shop < shop-2026-01-01-1200.sql
```

For SQLite, backing up is copying `database/database.sqlite` while
the application is idle.

## Rolling back to SQLite

1. Stop the application server (`Ctrl+C` on `php artisan serve`).
2. In `.env`, set `DB_CONNECTION=sqlite` and comment out or remove
   the `DB_HOST`/`DB_PORT`/`DB_USERNAME`/`DB_PASSWORD` lines (a
   leftover `DB_DATABASE=shop` would be treated as a file path, so
   remove that too unless you want a custom SQLite path).
3. Run:

   ```bash
   php artisan config:clear
   touch database/database.sqlite
   php artisan migrate --seed
   ```

Data does not move between engines automatically: rolling back starts
from a freshly seeded SQLite database. Export anything you need from
MySQL first (see Backups), and keep the dump if you may switch back.
