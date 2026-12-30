# AgriLink — Local Market System

A PHP/MySQL agricultural marketplace that connects **farmers** and **customers**, with an **admin** back office.

**Live site:** [https://agrilink-lms.x10.mx](https://agrilink-lms.x10.mx)

Farmers subscribe (monthly fee, paid via KBZ Pay / Wave Money with a payment slip), list products, manage stock and orders, and download sales and inventory reports (Excel + PDF). Customers browse the marketplace, manage a cart, place orders and review products. Administrators approve farmers, review payments, manage users, contacts and other admins.

## Live Deployment

| | |
| --- | --- |
| **URL** | [https://agrilink-lms.x10.mx](https://agrilink-lms.x10.mx) |
| **Host** | x10Hosting (Apache, PHP 8.1, MySQL/MariaDB) |
| **Storefront** | [agrilink-lms.x10.mx/marketplace](https://agrilink-lms.x10.mx/marketplace) |
| **Login** | [agrilink-lms.x10.mx/auth/login](https://agrilink-lms.x10.mx/auth/login) |
| **Sample catalog** | 16 seeded products across Dairy, Fruits, Vegetables, Seeds & Plants and Cooking Oils |

> All live links use HTTPS. If the free Let's Encrypt certificate is not active in the hosting control panel yet, enable it for `agrilink-lms.x10.mx` before sharing the site or using real accounts/payment details.

## Features

- **Public storefront** (`/marketplace`) — product search, category filters, sorting, featured farmers, farmer profile pages, reviews, contact form.
- **Customer dashboard** — cart (with tiered shipping calculation), checkout, order history and details, profile editing, product reviews.
- **Farmer dashboard** — product CRUD, order list and status updates (`pending`, `confirmed`, `shipped`, `delivered`, `cancelled`), sales/inventory dashboard, Excel (`.xlsx`) and PDF reports, profile and password management.
- **Admin dashboard** — statistics and user growth, farmer approval, payment slip review, customer/farmer deactivation, contact messages, admin management (create/delete/promote admins, super-admin only).
- **Subscription management** — admins can change the farmer monthly subscription price (`လစဉ်ကြေး | Per Month Price`, stored in the `settings` table under `farmer_monthly_price`) and update each farmer's subscription period; the configured price drives the registration total and payment page.
- **Farmer registration flow** — account details → subscription payment page (upload payment slip) → admin approval → login.

## Tech Stack

- PHP 8.1+ (uses `str_starts_with`), PDO MySQL, sessions
- MySQL 5.7+ / MariaDB 10.4+ (InnoDB, utf8mb4)
- Apache with `mod_rewrite` (`.htaccess` files included) or Nginx
- Composer: [PhpSpreadsheet](https://phpspreadsheet.readthedocs.io/) for Excel reports
- Bundled [FPDF](http://www.fpdf.org/) for PDF reports
- Front end: vanilla JS, Chart.js, SweetAlert2, Font Awesome (CDN)

## Project Structure

```
app/
  controllers/   Auth, Customer, Farmer, Admin controllers
  models/        Order model
  views/         auth, customer, farmer, admin views
config/          db.php (database configuration)
core/            App (router), Database (PDO singleton), helpers.php, fpdf186/
database/        schema.sql (sanitized schema + seed admin/categories/units)
public/          web root
  index.php      front controller
  marketplace.php public storefront
  router.php     router for PHP's built-in dev server
  .htaccess      rewrite rules
  css/, js/, image/, uploads/{profiles,payments,products}/
vendor/          Composer packages (PhpSpreadsheet)
Products/        local product photo library (not part of runtime and not committed)
```

## Database Configuration

Database credentials are resolved in this order (highest priority first):

1. Environment variables: `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` (also `APP_DEBUG=1` to show PHP errors).
2. Uncommitted file `config/db.local.php`.
3. Defaults: `127.0.0.1`, port `3306`, database `local_farmer_db`, user `root`, empty password.

`config/db.local.php` must return an array, for example for XAMPP where MySQL runs on port `3308`:

```php
<?php
return [
    'host'  => '127.0.0.1',
    'port'  => '3308',
    'name'  => 'local_farmer_db',
    'user'  => 'root',
    'pass'  => '',
    'debug' => true, // optional: show PHP errors locally
];
```

This file is listed in `.gitignore` so local credentials are never committed.

## Local Setup (XAMPP / WAMP / Laragon)

1. Copy the project to your web root, e.g. `C:\xampp\htdocs\local_market_system`.
2. Start Apache and MySQL. Create a database and import `database/schema.sql`:
   - `mysql -h 127.0.0.1 -P <port> -u root -e "CREATE DATABASE local_farmer_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"`
   - `mysql -h 127.0.0.1 -P <port> -u root local_farmer_db < database/schema.sql`
3. If your MySQL is not on the default port/credentials, create `config/db.local.php` as shown above.
4. Open `http://localhost/local_market_system/public/marketplace` (or `http://localhost/local_market_system/` when the root `.htaccess` rewrite is enabled).
5. Log in as the seed administrator at `/auth/login`:
   - Email: `admin@example.com`
   - Password: `Admin@12345`
   - **Change this password immediately** after the first login.

Alternative without Apache: `php -S 127.0.0.1:8000 -t public public/router.php` and open `http://127.0.0.1:8000/`.

Requirements: PHP extensions `pdo_mysql`, `zip` (for `.xlsx` exports), `gd` or `imagick` optional, `mbstring` recommended.

## Deploying to Production

Recommended setup: **document root points to `public/`**, PHP 8.1+, MySQL/MariaDB, HTTPS enabled, `AllowOverride All` so `.htaccess` files are honored.

1. Upload the project files (without local `config/db.local.php`).
2. Point the domain/subdomain document root to `public/`, or upload the whole project into `public_html` on shared hosting. The root `.htaccess` forwards requests into `public/`, and `app/`, `config/`, `core/`, `database/` deny direct access with `Require all denied` guards.
3. Create a MySQL database and import `database/schema.sql`.
4. Configure the connection with environment variables or `config/db.local.php`:
   - **Shared hosting (cPanel / DirectAdmin):** create `config/db.local.php` with the DB host, port, name, user and password provided by the host.
   - **PaaS / container hosts (Railway, Render, Fly.io, etc.):** set `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` and use `public/` as the web root.
5. Make sure `public/uploads/profiles`, `public/uploads/payments` and `public/uploads/products` are writable by PHP (`chmod 755` or `775`; files are stored with `0644`). Keep the placeholder image `public/uploads/products/default-product.jpg`.
6. Log in as the seed admin and change the password. Keep `APP_DEBUG` off in production so PHP errors are never shown to visitors; they are written to the server error log instead.
7. Enable HTTPS (e.g. Let's Encrypt in the hosting panel). Session cookies automatically get the `Secure` flag behind HTTPS; behind a reverse proxy make sure `X-Forwarded-Proto: https` is passed.

### Nginx (alternative to Apache)

```nginx
server {
    listen 80;
    server_name example.com;
    root /var/www/local_market_system/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?url=$uri&$args;
    }

    location = /marketplace {
        try_files $uri /marketplace.php;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
    }

    # Never execute scripts inside the uploads folder.
    location ~* ^/uploads/.*\.(php|phtml|phar|pl|py|cgi|sh|sql|html?)$ {
        deny all;
    }
}
```

## Security & Privacy Notes

- No real database dump or production credentials are included in this repository. `database/schema.sql` contains only the table structure plus a seed admin, categories and units. The default admin password hash is public — **change the password right after deploying**.
- User uploads (`public/uploads/`) are excluded from git by `.gitignore` because they may contain personal data (profile photos, payment slips, product photos).
- Uploaded images are validated by real file content (`getimagesize`) and stored under random names with safe extensions (`.jpg`, `.png`, `.gif`, `.webp`). `public/uploads/.htaccess` disables script execution and denies non-image file types.
- Session cookies are `HttpOnly` and `SameSite=Lax` (plus `Secure` on HTTPS), and `session.use_strict_mode` is enabled.
- `app/`, `config/`, `core/` and `database/` deny direct web access via `.htaccess`.
- Order numbers use a cryptographic random suffix; stock is decremented with a conditional update inside a transaction so concurrent orders cannot oversell.
- Not implemented yet: e-mail based password reset (`forgotPassword` / `resetPassword` are placeholders until an SMTP/mail service is configured) and CSRF tokens on forms. Add CSRF protection before exposing admin actions to untrusted users.
- Payment slips and orders are handled manually by admins/farmers; no real payment gateway is integrated.

## Routes Overview

| Area | URL examples |
| --- | --- |
| Storefront | `/marketplace`, `/marketplace?farmer_id=1`, `/marketplace?category=2&search=rice&sort=price_low` |
| Auth | `/auth/login`, `/auth/register`, `/auth/logout` |
| Customer | `/customer/dashboard`, `/customer/dashboard?page=cart`, `?page=checkout`, `?page=orders`, `?page=orderDetails&id=1`, `?page=profile` |
| Farmer | `/farmer/dashboard`, `/farmer/payment`, `/farmer/myProducts`, `/farmer/salesReports`, `/farmer/inventoryReports` |
| Admin | `/admin/dashboard` |

## License

AgriLink is the proprietary platform of its project owner. All application code, branding, and marketplace content belong to the project owner. Bundled third-party components (PhpSpreadsheet — MIT; FPDF — see `core/fpdf186/`) remain under their respective licenses.

---

## Author

**Satya Prakash**

- GitHub: [@satayaprakash720](https://github.com/satayaprakash720)
- Telegram: [@Harry_6600](https://t.me/Harry_6600)
