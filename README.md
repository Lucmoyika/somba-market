<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Somba Market access roles

- `super_admin` represents the platform owner. This role has a separate dashboard and can grant or remove operational administrator access.
- `admin` handles day-to-day marketplace operations, including catalog moderation. It cannot access the super-admin area.
- `vendor`, `customer`, `delivery`, and `support` use their own role-specific workspaces.

Seed the application roles and permissions, then promote an existing account to platform owner:

```bash
php artisan migrate
php artisan db:seed --class=RolePermissionSeeder
php artisan somba:promote-super-admin owner@example.com
```

The promotion command asks for confirmation, requires an existing account, and replaces that account's current roles. It never sets or prints a password. Demo accounts are only created in local and testing environments.

The super-admin workspace also allows managing application roles, assigning their available permissions, assigning roles to existing accounts, and editing platform identity/contact details, default currency (`CDF` or `USD`), and the commission rate. The commission rate is stored but is not applied to sales. Changing the default currency affects newly created products only; existing product prices are not converted.

The first customer checkout uses real, published products and a session-backed cart. Checkout requires a customer account and creates one order per store, preserving the product names and prices at purchase time. Stock is reserved when the order is placed and restored if the customer cancels while it is still pending. Delivery name, phone, and address are recorded on each store order. This initial flow does not collect online payment, delivery fees, or platform commission; the seller follows up about payment and delivery. A single store order cannot mix currencies.

Customers can save and manage multiple delivery addresses from their account. Checkout can use an address owned by the signed-in customer; its recipient and delivery details are loaded from the saved record rather than trusting edited form values.

After confirming receipt, a customer can leave or update a verified-purchase review. Customers and the responsible vendor can also exchange private messages tied to an order or service request. New messages create in-app notifications; real-time, email, and push delivery are not configured.

The public client pages are installable as a lightweight PWA. Offline fallback is limited to a clear connection-status page and versioned static assets; account, cart, checkout, and merchant data are never cached. Kinshasa neighborhood highlights are editorial copy, not customer testimonials or claims of verified local inventory.

## Local customer test data

On a local environment, `php artisan db:seed` creates four test stores, 16 orderable sample products (four each for food, fashion, pharmacy, and hardware), two sample services, and a customer test account. The seeder is guarded to run only in `local` and `testing`; these names, contact details, prices, and stock values are fictional test data, not verified merchant listings. The public navigation shows a notice in local and testing environments so this data is not mistaken for live inventory.

Production merchant listings must be entered from verified business information. The project brief describes required features but does not include merchant contacts, product prices, stock counts, or delivery rates. No online payment provider is active; a real payment integration requires provider credentials and an approved checkout flow.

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

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

You may also try the [Laravel Bootcamp](https://bootcamp.laravel.com), where you will be guided through building a modern Laravel application from scratch.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com/)**
- **[Tighten Co.](https://tighten.co)**
- **[WebReinvent](https://webreinvent.com/)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel/)**
- **[Cyber-Duck](https://cyber-duck.co.uk)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Jump24](https://jump24.co.uk)**
- **[Redberry](https://redberry.international/laravel/)**
- **[Active Logic](https://activelogic.com)**
- **[byte5](https://byte5.de)**
- **[OP.GG](https://op.gg)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
