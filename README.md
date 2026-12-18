# Asset Management System (Laragon)

Simple Asset Management System using PHP + MySQL (Laragon/phpMyAdmin).

## Features

- Login/logout with session auth (staff no + password)
- Role-based access (`admin` can create/update/delete assets and users, `staff` is read-only)
- Admin user management page
- CSRF protection on login and state-changing forms
- Add, edit, delete assets
- Search assets
- Filter by status
- Relational master data (categories, locations, suppliers, users)
- Asset statuses: `in_stock`, `assigned`, `maintenance`, `decommissioned`, `disposed`

## Requirements

- Laragon (Apache + PHP)
- MySQL (included in Laragon)
- PHP PDO MySQL extension (`pdo_mysql`)

## Run in Laragon

1. Place project in:

   `C:\laragon\www\asset_ms`

2. Start Laragon.
3. Open phpMyAdmin from Laragon and import schema file:

   `database/mysql_schema.sql`

   or from Laragon Terminal:

   `mysql -u root < database/mysql_schema.sql`

3. Open:

   - `http://localhost/asset_ms`
   - or if Auto Virtual Hosts is enabled: `http://asset_ms.test`

4. Use the app.

## Main Files

- `index.php` - UI and request handling
- `login.php` - login page
- `logout.php` - logout endpoint
- `users.php` - admin user management page
- `src/Database.php` - MySQL PDO connection
- `src/AuthRepository.php` - login authentication query
- `src/UserRepository.php` - user listing + creation
- `src/Csrf.php` - CSRF token helpers
- `src/AssetRepository.php` - CRUD queries + lookup lists
- `database/mysql_schema.sql` - complete MySQL schema

## Notes

- If you get "could not find driver", enable MySQL PDO in `php.ini`:
   - `extension=pdo_mysql`
- Then restart Laragon.

## Default DB Config

Current defaults in code:

- Host: `127.0.0.1`
- Port: `3306`
- Database: `asset_ms`
- Username: `root`
- Password: `` (empty)

You can override with environment variables:

- `DB_HOST`
- `DB_PORT`
- `DB_DATABASE`
- `DB_USERNAME`
- `DB_PASSWORD`
