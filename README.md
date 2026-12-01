<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Customer management

Administrators can manage customer accounts at `/admin/customers`. Customers are stored in `users` with `utype` set to `USR`; the status column is added by the customer status migration. Run `php artisan migrate` before using this feature.

Blocked accounts cannot sign in and existing sessions are logged out on their next web request. Customers with orders cannot be deleted; other customer deletions are permanent. Total spent is not yet available.

In My Account, customers can update their name, email and password under Account Details. Their phone number is displayed read-only and can be changed by an administrator.

## Admin settings

Run `php artisan migrate` before using settings. Administrators can update their own name, email, 10-digit phone number, password and profile photo (JPG, PNG or WebP, up to 2 MB). Photos are stored on Laravel's local disk and served only to the signed-in administrator.

The store name appears in the storefront title and footer. Currency remains IDR. Taking the store offline prevents checkout and all new orders, including admin-created orders, while existing orders, payments and Midtrans notifications remain available. The order notification email is saved but no notifications are sent; two-factor authentication is not yet available.

## Admin dashboard

The dashboard counts all orders, customer accounts (including blocked customers), and products. Total sales is the sum of orders currently marked paid, including tax and shipping; refunded and partially refunded orders are excluded because refund amounts are not recorded. Monthly comparisons use the creation date and current payment status, not the payment date, in the application timezone. No percentage is shown when the previous month has no data. Recent Orders lists the five most recent orders.

## Contact messages

Visitors can send a message through `/contact`, including without signing in. Messages are stored in the database and can be read under Contact Messages in the admin panel; they are not emailed. Run `php artisan migrate` before using this feature. Contact submissions are limited to five per minute per visitor. Public phone, email and address details are not configured yet.

## Orders and Midtrans Sandbox

Run `php artisan migrate` before using orders. Admins can create orders and advance paid orders through processing, shipping, and delivery. Customers can place orders from their cart and view them in My Account under Orders. Current product prices and stock are checked when the order is placed; stock is reserved immediately. Prices are IDR; coupons are applied to the subtotal before 10% VAT, and the final amount is rounded to whole rupiah. Admin-created orders have no coupon or shipping charge.

Customer checkout requires a JNE rate selected in the cart. Choose the destination using the province, city, district and village dropdowns; JavaScript is required. Set `RAJAONGKIR_API_KEY` and `RAJAONGKIR_ORIGIN_ID` in the local `.env`, without committing either credential. The origin must be the RajaOngkir V2 destination ID for **Kampung Tengah, Kramat Jati, Jakarta Timur**; find the exact ID using the [destination search API](https://rajaongkir.com/docs/shipping-cost/endpoint-rajaongkir-for-search-base/search-destination-rajaongkir) and your own API key. Multiple postal codes may match: select the one for the actual dispatch address. Shipping quotes expire after 30 minutes and must be recalculated if the cart or product weights change. Products already in the database receive a default weight of 1000 grams; update each to its actual shipping weight. New products require a weight in grams.

Customers can save separate billing and shipping addresses in My Account. Checkout prefills the saved shipping address and can optionally update it; each order retains its own shipping address snapshot. The order confirmation page displays that address and offers the existing Midtrans payment flow.

Set `MIDTRANS_SERVER_KEY` and `MIDTRANS_CLIENT_KEY` in the local `.env` to the corresponding **sandbox** keys. Never commit the keys. Set the Midtrans sandbox HTTP notification URL to the publicly reachable HTTPS URL `/midtrans/notification`. Localhost alone cannot receive Midtrans notifications. Payment is marked paid only after a signed notification is checked against the Midtrans status API; browser callbacks do not confirm payment. No production Midtrans endpoint is configured.

An unpaid order can be cancelled by an admin only before payment preparation starts. After that, stock is restored only when Midtrans confirms cancellation, expiry, denial, or failure. A Snap page abandoned before a payment method is selected may not generate a status notification, so its stock can remain reserved. If requesting a Snap token fails or times out, the order remains reserved and payment retries are disabled because Midtrans may have received the request; reconcile the order with Midtrans before taking any action. Refunds and automatic reconciliation are not implemented. Do not use this sandbox implementation for real payments without completing and testing those operational workflows.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
