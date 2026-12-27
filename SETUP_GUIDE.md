# SETUP_GUIDE

## Project Overview

Food Delivery is a complete PHP-based web application for restaurant discovery, menu ordering, cart management, checkout, and admin operations. The project includes:

- User registration/login
- Restaurant list and menu browsing
- Add to Cart, quantity updates, and checkout
- Order history and payment flow
- Admin panel for managing restaurants, food items, orders, and users
- Responsive UI for mobile and desktop

## Installation Steps

1. Clone or copy project to your web server folder (e.g., `C:\xampp\htdocs\Food Delivery`).
2. Ensure PHP and MySQL are installed (XAMPP recommended)
3. Start web server and database (Apache + MySQL)
4. Open browser at `http://localhost/Food%20Delivery/index.php`

## Required Dependencies

- PHP 7.4+ (8.x recommended)
- MySQL or MariaDB
- cURL extension enabled
- PDO extension enabled (pdo_mysql)
- `session` support (usually default)

## Environment Variables (.env example)

This project currently uses a static `db.php` config. If you migrate to a `.env`, use this sample:

```
DB_HOST=localhost
DB_NAME=food_delivery
DB_USER=root
DB_PASS=
DB_CHARSET=utf8mb4

APP_URL=http://localhost/Food%20Delivery
SESSION_LIFETIME=1440
```

## Database Setup (MySQL)

1. Create the database:

```sql
CREATE DATABASE IF NOT EXISTS food_delivery CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE food_delivery;
```

2. Run creation scripts:

- `create_tables.php`
- `init-db.php` (or `init-db-tables.php`)

3. Seed initial values using the available init scripts:

- `init_categories.php`
- `migrate_database.php` (if available)

4. Confirm tables exist: `users`, `restaurants`, `food_items`, `cart`, `cart_items`, `orders`, `payments`, etc.

## Run Application

- Browse `index.php` for users
- `login.php` for user login
- `register.php` to create accounts
- `menu.php` and `cart.php` for shopping flow
- `checkout.php` and `order-success.php` for checkout
- `admin-panel.php` for admin operations

## Common Troubleshooting

- `Headers already sent`: Remove whitespace before `<?php` or after `?>` in included files.
- `Access denied` to DB: verify username/password in `db.php` and database exists.
- `Session not working`: verify `session_start()` is called and browser cookies are enabled.
- `Page not found`: confirm URL path and remove spaces with `%20` in local urls.
- `Could not connect`: check Apache/MySQL are running in XAMPP and your connection credentials.

## Notes

- The project uses existing `README.md` for full from-feature documentation.
- All `.md` and `.txt` files except `README.md` were removed for clean deliverable and faster navigation.
- If migrating to modern structure, place PHP app into `/src`, static assets into `/public`, controllers under `/controllers`, and shared helpers under `/helpers`.
