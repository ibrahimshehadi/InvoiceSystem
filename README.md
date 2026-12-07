# Invoice System

A lightweight, bilingual (Arabic/English) invoice management application built with PHP, MySQL, HTML, CSS, and vanilla JavaScript.

## Features

- User registration and login using a phone number
- CSRF protection and securely hashed passwords
- Create, update, delete, search, and print invoices
- Track total, paid, remaining amount, due date, and payment status
- Upload a PNG, JPEG, or WebP logo/watermark (up to 5 MB)
- Optional image-background removal when the PHP GD extension is available
- WhatsApp invoice sharing links
- Arabic and English interface with RTL support
- Responsive dashboard and customer/settings pages

## Screenshots

_All screenshots use demo data._

| Dashboard | Invoice log |
|---|---|
| ![Dashboard](docs/screenshots/dashboard.png) | ![Invoice log](docs/screenshots/invoice-log.png) |

| Create an invoice | Customers |
|---|---|
| ![Create an invoice](docs/screenshots/create-invoice.png) | ![Customers](docs/screenshots/customers.png) |

**Arabic interface (RTL)**

![Arabic dashboard](docs/screenshots/dashboard-arabic.png)

## Requirements

- PHP 8.0 or newer with PDO MySQL and Fileinfo
- MySQL 5.7+ or MariaDB 10.4+
- PHP GD (optional, used for logo background removal)
- A local web server such as Apache/XAMPP

## Quick start with XAMPP

1. Copy the project folder into `C:\xampp\htdocs\InvoiceSystem-ServerSideProject`.
2. Start Apache and MySQL from the XAMPP Control Panel.
3. Open phpMyAdmin and import `database.sql`.
4. Visit `http://localhost/InvoiceSystem-ServerSideProject/register.php`.
5. Create an account, then sign in.

The default database connection is suitable for a standard local XAMPP setup:

```text
Host: 127.0.0.1
Database: invoice_system
User: root
Password: (empty)
```

For another environment, set `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, and optionally `DB_CHARSET`. See `.env.example` for the supported names. The application reads real operating-system/server environment variables; it does not load the `.env` file automatically.

## Command-line development server

After creating the database and configuring the environment, run:

```powershell
php -S localhost:8000
```

Then open `http://localhost:8000/register.php`.

## Project structure

```text
assets/             Static images
Presentation/       Setup guides, study notes, and project presentation
uploads/            User-uploaded files (ignored by Git)
auth_helpers.php    Authentication, validation, and CSRF helpers
database.sql        Database schema
db.php              Database connection and schema compatibility checks
index.php           Main application and dashboard
lang.php            Arabic and English translations
login.php           Login page
register.php        Registration flow
script.js           Browser-side behavior
styles.css          Application styles
```

Additional Windows and virtual-host instructions are available in [`Presentation/QUICK_START.md`](Presentation/QUICK_START.md) and [`Presentation/XAMPP_VIRTUALHOST_SETUP.md`](Presentation/XAMPP_VIRTUALHOST_SETUP.md).

## Validation

Lint all PHP files before committing:

```powershell
Get-ChildItem -Filter *.php | ForEach-Object { php -l $_.FullName }
```

GitHub Actions runs the same PHP syntax check automatically on pushes and pull requests.

## Security notes

- Never commit real database credentials. Configure them as server environment variables.
- Uploaded files are runtime data and are excluded from Git.
- In production, serve the application over HTTPS and use a dedicated database user with only the permissions it needs.

## License

No open-source license has been selected. All rights are reserved unless the repository owner adds a license.
