# DematLedger

A web application for managing demat accounts, stock holdings, and related market updates. Built with PHP, MySQL/MariaDB, HTML, CSS, and JavaScript for local use with XAMPP.

## What it does

- User registration, sign-in, logout, and password reset
- Demat account management (add, edit, delete)
- Holdings tracking per demat account (quantity, purchase price)
- Portfolio summary with invested amount, estimated value, and profit/loss based on company prices saved in the system
- Company directory with search and status filtering
- IPO and news updates published by an administrator, including RSS feed import
- Profile management with avatar upload
- CSV export of holdings
- Admin panel for companies, IPO/news, users, reports, and RSS importing
- Light/dark theme
- Legacy redirect routes (`/demat/*` → My Demat, `/portfolio/*` → Holdings) kept for older links

The app does not connect to live stock exchange feeds. Company prices are stored in the database and can be maintained through the admin panel.

## Tech stack

- PHP 8.x (procedural)
- MySQL or MariaDB (MySQLi)
- HTML, CSS, vanilla JavaScript
- XAMPP (Apache + MySQL)

## Project structure

```text
portfolio-management-system/
├── admin/          Admin pages (companies, news, users, reports, RSS importer)
├── assets/         CSS, JavaScript, and images
├── backup/         Archived legacy landing page snapshot
├── config/         App and database configuration
├── demat/          Legacy redirects to My Demat
├── includes/       Shared auth, session, layout, and helpers
├── portfolio/      Legacy redirects to Holdings
├── index.php       Public landing page
├── dashboard.php   User dashboard
├── holdings.php    Holdings and portfolio view
├── my_demat.php    Demat accounts
├── companies.php   Company directory
├── ipo-news.php    Published IPO/news
├── login.php       Sign-in
├── register.php    Account creation
├── profile.php     Profile, avatar, and password management
├── export_holdings.php  CSV export
├── avatar.php      Authenticated avatar serving (owner/admin only)
├── forgot_password.php  Password-reset request
└── reset_password.php  Password reset (token-based)
```

## Database

The application uses these tables:

- `users` (accounts, roles, account status, last-login timestamps, avatars)
- `demat_accounts`
- `holdings`
- `companies`
- `password_resets` (expiring, hashed reset tokens)
- `ipo_news` (admin-published and RSS-imported items)
- `rate_limits` (login/registration throttling)

A fresh setup needs a database export or schema imported separately — it is not bundled with the code. The local `portfolio_management.sql` in the project root is a development export (ignored by git) and may contain sample data.

## Local setup (XAMPP)

1. Place the project in `C:\xampp\htdocs\portfolio-management-system`.
2. Start Apache and MySQL in XAMPP.
3. Create a MySQL database named `portfolio_management`.
4. Import the project SQL schema/data into that database.
5. Review `config/database.php` and update credentials if your local MySQL setup differs.
6. Open `http://localhost/portfolio-management-system/`.

Default database config expects:

- Host: `localhost`
- Database: `portfolio_management`
- User: `root`
- Password: *(empty)*

## Security notes

- Passwords are hashed with `password_hash()`
- Database queries use prepared statements
- Session cookies use `HttpOnly`, `SameSite=Lax`, and strict session mode
- State-changing forms use CSRF tokens
- Demat/holdings actions are scoped to the signed-in user
- Admin pages require an active admin account
- Login and registration endpoints are rate-limited
- Disabled accounts are rejected at login and their existing sessions are invalidated on the next request
- Successful sign-ins record `last_login_at`; registration emails are normalized to lowercase

## Development checks

Run PHP syntax validation from the project root:

```text
C:\xampp\php\php.exe -l login.php
C:\xampp\php\php.exe -l holdings.php
C:\xampp\php\php.exe -l includes\rate_limit.php
```

There is no formal automated test suite or CI workflow; browser workflows and database behavior should be tested manually with a local XAMPP installation.

## Notes

This is a local academic project. Review and harden configuration before using it in any shared or production environment.
