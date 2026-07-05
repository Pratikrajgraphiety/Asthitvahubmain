# AstitvaHub

One Link. Your Complete Digital Identity.

AstitvaHub is a PHP 8+ and MySQL digital profile platform with public profile pages, QR sharing, vCard contact downloads, dashboard editing, admin management, analytics and Razorpay checkout for paid plan upgrades.

## Quick Start On XAMPP

1. Place the project at `htdocs/Card`.
2. Import `database.sql` into MySQL.
3. Copy `.env.example` to `.env`.
4. Update database and Razorpay values in `.env`.
5. Open `http://localhost/Card`.

Seeded admin:

- Email: `admin@astitvahub.local`
- Password: `Admin@12345`

Change this account before launch.

## Hostinger Upload

This project is ready for Hostinger shared hosting with `index.php` in the main web root.

Upload the project contents into `public_html` like this:

```text
public_html/
|-- index.php
|-- .htaccess
|-- .env
|-- app/
|-- config/
|-- database/
|-- public/
|-- routes/
|-- storage/
`-- database.sql
```

The root `.htaccess` sends clean URLs to `public/index.php` and blocks direct access to internal folders, dotfiles and SQL files.

Full deployment checklist: `HOSTINGER_DEPLOYMENT.md`

## Razorpay Integration

Razorpay is configured through `.env`:

```env
PAYMENT_GATEWAY=razorpay
RAZORPAY_KEY_ID=your_razorpay_key_id
RAZORPAY_KEY_SECRET=your_razorpay_key_secret
```

Checkout flow:

1. User selects a paid plan in `/dashboard/upgrade`.
2. Server creates a Razorpay order.
3. Browser opens Razorpay Checkout.
4. Checkout returns the Razorpay payment ID, order ID and signature.
5. The app verifies the signature on `/payment/verify`.
6. The app marks the user's payment paid and activates the plan.

Public approval pages are included:

- `/terms-and-conditions`
- `/privacy-policy`
- `/disclaimer`
- `/refund-cancellation-policy`
- `/contact-us`

## Stack

- PHP 8.1+
- MySQL with PDO
- Bootstrap 5
- Vanilla JavaScript
- Razorpay hosted checkout
- Custom lightweight MVC, no Composer required
