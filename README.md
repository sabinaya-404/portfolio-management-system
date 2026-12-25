# Portfolio Management System

A web application for managing Demat accounts, stock holdings, and portfolio information. It was built as a BCA college project with procedural PHP, MySQL/MariaDB, HTML, CSS, and vanilla JavaScript for local use with XAMPP.

Prices are company-level: each company has one `current_price` maintained by an administrator, and every holding in that company is valued with it. There is no per-holding current price and no live market data.

## Features

### User features

- Registration and login with session-based authentication
- Password reset by email link (see the local-development note below)
- Up to 10 Demat accounts per user, with add, edit, and delete
- Holdings per Demat account, with quantity and purchase price
- Portfolio totals and profit/loss based on company prices
- Company directory with search and status filtering
- Published IPO and financial news
- Profile page: change display name, change password, and upload or remove a profile photo
- CSV export of your holdings (all accounts, or one Demat account)
- Light and dark theme toggle

### Admin features

Administrators can:

- Manage companies and maintain each company's current price
- Activate or deactivate companies (existing holdings stay visible and valued; new holdings in inactive companies are blocked)
- Add, edit, publish, unpublish, and delete IPO/news entries
- Import news from an RSS feed
- Enable or disable user accounts and change user roles (an admin cannot disable or demote their own account, or remove the last active admin)
- View portfolio and system reports, with CSV export of the company summary

## Technology stack

- PHP 8.x with MySQLi
- MySQL or MariaDB
- HTML5, CSS3, and vanilla JavaScript
- XAMPP for local development

The project does not use a PHP framework, a JavaScript framework, or Composer packages. There is no `vendor/` directory.

## Security controls

The application includes:

- Password hashing with PHP's `password_hash` and `password_verify`
- Password policy on registration, reset, and profile change: 8 to 72 characters with uppercase, lowercase, digit, and special character
- Prepared MySQLi statements
- Session hardening and session ID regeneration on login and password reset
- CSRF tokens on state-changing forms
- Ownership checks for user Demat accounts and holdings
- Database-backed administrator authorization
- Login and registration rate limiting, plus rate limiting on password reset requests
- Password-reset tokens stored only as SHA-256 hashes, expiring after 1 hour, with previous tokens for the user invalidated
- Escaped output for values displayed in HTML

This is a college project for local development and demonstration. It is not production software: there is no HTTPS setup, email verification, or email-change flow.

## Project structure

```text
/
├── admin/                  Administrator pages (users, companies, news, reports, RSS import)
├── assets/                 CSS, browser-side JavaScript, images, and avatar uploads
├── config/                 Local database configuration (copied from the example)
├── database/               Tracked schema and demo seed (portfolio_management.sql)
├── demat/                  Redirect stubs for old Demat URLs
├── docs/                   Project documents
├── includes/               Auth, session, rate limiting, logging, RSS import, and layout partials
├── portfolio/              Redirect stubs for old holdings URLs
├── tools/                  Smoke test script
├── add_demat.php           Add a Demat account (maximum 10 per user)
├── avatar.php              Serve uploaded profile photos
├── companies.php           Company directory
├── dashboard.php           User dashboard and portfolio totals
├── delete_demat.php        Delete a Demat account
├── edit_demat.php          Edit a Demat account
├── export_holdings.php     CSV export of holdings
├── forgot_password.php     Password reset request
├── holdings.php            Holdings for one Demat account
├── index.php               Public landing page
├── ipo-news.php            IPO and news listing
├── login.php               Login page
├── logout.php              Log out and end the session
├── my_demat.php            Demat account list
├── profile.php             Profile, password change, and avatar upload
├── register.php            Registration page
└── reset_password.php      Set a new password from a reset link
```

Profile photos are stored in `assets/uploads/avatars/` (uploaded files are ignored by git). The schema includes a nullable `users.avatar` column; for a database created before this column existed, add it with:

```text
ALTER TABLE users ADD COLUMN avatar VARCHAR(255) NULL AFTER last_login_at;
```

## Database

The application uses these tables: `users`, `demat_accounts`, `holdings`, `companies`, `ipo_news`, `password_resets`, and `rate_limits`.

`database/portfolio_management.sql` is the tracked setup file. It creates the tables with the foreign keys and unique constraints the code relies on, plus a fake-data seed:

- One admin and two demo users at `@example.com` addresses
- Three companies with non-zero prices
- Demat accounts and holdings for the demo users
- Two published news entries

The seed tables use `CREATE TABLE IF NOT EXISTS`, but the seed inserts use fixed IDs, so import the file once into an empty database. For an existing database created before the `unique_ipo_news_source` index existed, remove duplicate `source_url` values first (keeping one row per URL), then run `ALTER TABLE ipo_news ADD UNIQUE KEY unique_ipo_news_source (source_url);`

## Local setup with XAMPP

### Requirements

- Windows with XAMPP (Apache and MySQL/MariaDB running)
- PHP 8.x (the XAMPP-bundled PHP works)

### Installation

1. Place the project in the XAMPP web directory:

   ```text
   C:\xampp\htdocs\portfolio-management-system
   ```

2. Start **Apache** and **MySQL** in the XAMPP Control Panel.

3. Create the database and import the schema and seed. In phpMyAdmin, create a database named `portfolio_management` (collation `utf8mb4_unicode_ci`), open the **Import** tab, and import `database/portfolio_management.sql`. From the command line:

   ```text
   C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE portfolio_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   C:\xampp\mysql\bin\mysql.exe -u root portfolio_management < database\portfolio_management.sql
   ```

4. Copy the database configuration example to the local config file:

   ```text
   config\database.example.php  ->  config\database.php
   ```

   The usual XAMPP defaults are host `localhost`, database `portfolio_management`, username `root`, and an empty password. `config/database.php` is a local file: do not commit your version of it with real credentials.

5. Open the application:

   ```text
   http://localhost/portfolio-management-system/
   ```

### Demo accounts

All seed accounts use one demo-only password. Change or delete these accounts if you import the seed anywhere beyond your own machine.

| Email | Role | Password |
| --- | --- | --- |
| `admin@example.com` | Admin | `DemoPass1!` |
| `user1@example.com` | User | `DemoPass1!` |
| `user2@example.com` | User | `DemoPass1!` |

You can also register a new account from the registration page. New accounts start with the `user` role; an existing admin can promote them from **Admin → Manage Users**.

### Password reset on localhost

Request a reset from the **Forgot password?** link on the login page. The reset link expires after 1 hour and each new request invalidates earlier links for that user.

There is no bundled mail transport. If you create a local `config/mail.php` that sets `$reset_from_email`, the app sends the link with PHP's `mail()` function. Without it, and only when the site is served from `localhost`, the page displays the reset link directly and labels it as local-development only. Outside localhost the link is never displayed.

## Configuration files

These are local files and are covered by `.gitignore`:

```text
config/database.php   (copy config/database.example.php; $base_url builds reset links)
config/mail.php       (optional; sets $reset_from_email)
```

The root `.htaccess` denies web access to `config/`, `logs/`, `*.sql`, and `*.log` when the app runs under Apache with `mod_rewrite` enabled, as in XAMPP.

## Development checks

Run PHP syntax validation from the project root:

```text
C:\xampp\php\php.exe -l login.php
```

A smoke test lints every PHP file, starts PHP's built-in server, and checks the public pages (with MySQL running and `config/database.php` configured). Set credentials in the environment to also check a logged-in session:

```text
C:\xampp\php\php.exe tools\smoke_test.php

# PowerShell, authenticated checks
$env:SMOKE_EMAIL="you@example.com"; $env:SMOKE_PASSWORD="your-password"
C:\xampp\php\php.exe tools\smoke_test.php
```

There is no full automated test suite or CI workflow. Test browser workflows manually against a local database.

## Limitations

- Local college project scope only. It is not hardened or reviewed for public deployment.
- No email verification, email change, or account recovery beyond password reset.
- Company prices are entered by an administrator. There is no live market feed and no per-holding price.
- A user can link at most 10 Demat accounts.
- Password reset email depends on a locally configured mail transport. The localhost fallback does not work on any other host.
