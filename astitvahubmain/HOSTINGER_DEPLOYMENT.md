# Hostinger Deployment And Razorpay Setup

Use this checklist when uploading AstitvaHub to Hostinger shared hosting.

## 1. Upload Structure

Upload the contents of this project into Hostinger `public_html` so the root looks like this:

```text
public_html/
|-- index.php
|-- .htaccess
|-- .env
|-- app/
|-- config/
|-- database/
|-- public/
|   |-- index.php
|   |-- assets/
|   `-- uploads/
|-- routes/
|-- storage/
`-- database.sql
```

`index.php` must stay in the main root directory. The root `.htaccess` forwards clean URLs into `public/index.php` and blocks direct browser access to `.env`, `app/`, `config/`, `database/`, `routes/`, `storage/`, `.git`, and `database.sql`.

## 2. Hostinger Requirements

Set the hosting account to PHP 8.1 or newer.

Enable these PHP extensions if Hostinger lets you choose them:

- `pdo_mysql`
- `curl`
- `mbstring`
- `fileinfo`
- `json`
- `openssl`

Make these folders writable:

- `public/uploads`
- `storage`
- `storage/mail`
- `storage/logs`
- `storage/qrcodes`

## 3. Database

1. Create a MySQL database in Hostinger hPanel.
2. Open phpMyAdmin.
3. Import `database.sql` from the project root.
4. Put the Hostinger database details into `.env`.

Seeded admin login:

- Email: `admin@astitvahub.local`
- Password: `Admin@12345`

Change this admin email and password before launch.

## 4. Production `.env`

Create `.env` from `.env.example` and edit it on Hostinger:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://yourdomain.com
APP_TIMEZONE=Asia/Kolkata
APP_KEY=generate-a-long-random-secret-here
BUSINESS_LEGAL_NAME=Graphiety
BUSINESS_ADDRESS=Your full business address

DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=your_hostinger_database
DB_USERNAME=your_hostinger_database_user
DB_PASSWORD=your_hostinger_database_password

PAYMENT_GATEWAY=razorpay
RAZORPAY_KEY_ID=your_razorpay_key_id
RAZORPAY_KEY_SECRET=your_razorpay_key_secret
```

Use test keys while testing and live keys only after Razorpay is ready for production payments.

## 5. Razorpay Setup

The app is wired for Razorpay Checkout:

- Server creates an order at Razorpay.
- Browser opens Razorpay Checkout using the JavaScript SDK.
- Checkout returns the Razorpay payment ID, order ID and signature.
- The app verifies the signature on `/payment/verify`.
- The app activates the paid plan for the signed-in user after verification.

Use these live URLs after upload:

```text
Status URL:
https://yourdomain.com/payment/return?order_id={order_id}
```

No payment webhook is required for the current checkout flow. The browser posts Razorpay's signed checkout response back to `/payment/verify`.

Official Razorpay docs:

- Standard Checkout: https://razorpay.com/docs/payments/payment-gateway/web-integration/standard/integration-steps/
- Create Order API: https://razorpay.com/docs/api/orders/create/

## 6. Approval Checklist

Before launch, check these public URLs:

- `https://yourdomain.com/`
- `https://yourdomain.com/register`
- `https://yourdomain.com/login`
- `https://yourdomain.com/terms-and-conditions`
- `https://yourdomain.com/privacy-policy`
- `https://yourdomain.com/disclaimer`
- `https://yourdomain.com/refund-cancellation-policy`
- `https://yourdomain.com/contact-us`

Make sure:

- HTTPS is active.
- Pricing is visible on the home page.
- Contact email, phone and business address are real.
- Terms, privacy and refund policy pages do not contain placeholders.
- Paid plan checkout opens in Razorpay.
- A successful Razorpay payment marks only that user's payment as `paid` and activates the selected plan.
- The site does not ask customers to enter card or UPI details directly on your server.

## 7. Go Live

After Razorpay approval:

1. Replace test keys with production keys.
2. Confirm `PAYMENT_GATEWAY=razorpay`.
3. Confirm `APP_URL` uses `https://`.
4. Run one low-value live payment.
5. Confirm the order appears in Admin > Payments and the user's plan activates.
