# DematLedger

A web application for managing demat accounts, stock holdings, and related market updates. Built with PHP, MySQL/MariaDB, HTML, CSS, and JavaScript for local use with XAMPP.

## What it does

- User registration, sign-in, logout, and password reset
- Demat account management (add, edit, delete)
- Holdings tracking per demat account (quantity, purchase price)
- Portfolio summary with invested amount, estimated value, and profit/loss based on company prices saved in the system
- Company directory with search and status filtering
- IPO and news updates published by an administrator
- Admin panel for companies, IPO/news, users, and reports
- Light/dark theme

The app does not connect to live stock exchange feeds. Company prices are stored in the database and can be maintained through the admin panel.

## Tech stack

- PHP 8.x (procedural)
- MySQL or MariaDB (MySQLi)
- HTML, CSS, vanilla JavaScript
- XAMPP (Apache + MySQL)

## Project structure

```text
portfolio-management-system/
├── admin/          Admin pages
├── assets/         CSS and JavaScript
├── config/         App and database configuration
├── includes/       Shared auth, session, layout, and helpers
├── index.php       Public landing page
├── dashboard.php   User dashboard
├── holdings.php    Holdings and portfolio view
├── my_demat.php    Demat accounts
├── companies.php   Company directory
├── ipo-news.php    Published IPO/news
├── login.php       Sign-in
├── register.php    Account creation
└── reset_password.php  Password reset (token-based)
```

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

## Notes

This is a local academic project. Review and harden configuration before using it in any shared or production environment.
