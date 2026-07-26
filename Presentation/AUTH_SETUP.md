# Login/Register Setup

## Project files

Simple file order for the university project:

```text
InvoiceSystem-ServerSideProject/
├── db.php          Database connection
├── register.php    Create a new account
├── login.php       Login with email and password
├── logout.php      Logout and clear the session
├── index.php       Protected invoice system page
├── database.sql    Database and users table
├── styles.css      Page design
└── script.js       Invoice page JavaScript
```

## 1. Start XAMPP

Start both services:

- Apache
- MySQL

## 2. Create the database

Open phpMyAdmin:

```text
http://localhost/phpmyadmin
```

Then import this file:

```text
database.sql
```

It creates:

- database: `invoice_system`
- table: `users`

## 3. Check database settings

The database connection is in:

```text
db.php
```

Default XAMPP settings are already used. For another environment, configure
these server environment variables:

```text
DB_HOST=127.0.0.1
DB_NAME=invoice_system
DB_USER=root
DB_PASS=
DB_CHARSET=utf8mb4
```

The `.env.example` file documents the supported names, but PHP must receive
them from the operating system or web server; this project does not load a
`.env` file automatically.

## 4. Open the pages

Register:

```text
http://localhost/InvoiceSystem-ServerSideProject/register.php
```

Login:

```text
http://localhost/InvoiceSystem-ServerSideProject/login.php
```

Invoice system:

```text
http://localhost/InvoiceSystem-ServerSideProject/index.php
```

`index.php` now requires login. Passwords are saved with PHP password hashing, not plain text.

## 5. How it works

`register.php` saves the user in the `users` table.

`login.php` checks the email and password. If they are correct, it saves the user id and name in the PHP session.

`index.php` checks the session. If there is no logged-in user, it redirects to `login.php`.

`logout.php` destroys the session and returns the user to `login.php`.
