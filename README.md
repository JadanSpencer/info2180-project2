# Dolphin CRM (INFO2180 Project 2)

## Run it with XAMPP
1. Put this folder in `htdocs` and start Apache and MySQL.
2. In phpMyAdmin, use Import to run `schema.sql`.
3. Open http://localhost/dolphin-crm/

Log in with `admin@project2.com` / `password123`.

## Run it without XAMPP
    mysql -u root -p < schema.sql
    DB_PASS=yourpassword php -S localhost:8000

Needs PHP 8.1 or newer with `pdo_mysql` and `mbstring`. Database settings are in `config.php`.

## Layout
- `index.html`, `assets/`: single page; all loading and saving uses `fetch`
- `api/`: PHP endpoints returning JSON
- `schema.sql`: tables and the admin account

## Security
- Passwords: `password_hash()` / `password_verify()`
- SQL injection: prepared statements
- XSS: input is stripped of tags (except passwords); all data is rendered as text
- Admin pages: role checked on the server on every request
- CSRF token on every change after login
