<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Getting Started

**Loan Manager SaaS** is a Laravel 12 loan-management platform with M-PESA (Daraja) integration, multiple payment gateways (Stripe, Razorpay, Mollie), SMS notifications (Twilio, Vonage, TextMagic), PDF generation, Excel export, and 2FA.

### Prerequisites

- **PHP** >= 8.2 with extensions: `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, `gd`, `curl`
- **Composer** (PHP dependency manager)
- **Node.js** & **npm** (Vite-based frontend build)
- **MySQL** (default database: `laravel_loan_manager`)
- A Safaricom Daraja developer account for M-PESA — [developer portal](https://developer.safaricom.co.ke/)

### Installation

1. **Clone the repository**
   ```bash
   git clone https://github.com/Benardkosgei/Loan-Manager-SaaS.git
   cd Loan-Manager-SaaS
   ```

2. **Install PHP dependencies**
   ```bash
   composer install
   ```

3. **Install frontend dependencies**
   ```bash
   npm install
   ```

4. **Configure the environment**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Then edit `.env` and set your database credentials:
   ```env
   DB_DATABASE=laravel_loan_manager
   DB_USERNAME=your_db_user
   DB_PASSWORD=your_db_password
   ```
   For M-PESA, add your Daraja sandbox credentials:
   ```env
   MPESA_CONSUMER_KEY=your_consumer_key
   MPESA_CONSUMER_SECRET=your_consumer_secret
   MPESA_ENVIRONMENT=sandbox
   MPESA_CALLBACK_URL=https://your-domain.example/v2/safpay/callback
   MPESA_INITIATOR_NAME=your_daraja_initiator
   MPESA_SECURITY_CREDENTIAL=your_encrypted_security_credential
   MPESA_STATUS_CALLBACK_TOKEN=use-a-long-random-secret
   ```
   Configure the transaction-status result and timeout URLs as public HTTPS endpoints under `/v2/safpay/status/result` and `/v2/safpay/status/timeout`. The app adds the status callback token to these URLs.

5. **Create the database and run migrations**
   Create an empty `laravel_loan_manager` database in MySQL, then:
   ```bash
   php artisan migrate
   ```
   To reset and populate demo data (if seeders are present):
   ```bash
   php artisan migrate:fresh --seed
   ```

6. **Build the frontend assets**
   ```bash
   npm run dev      # local development with hot reload
   # or
   npm run build    # production build
   ```

7. **Start the development server**
   ```bash
   php artisan serve
   ```
   The app is served at `http://localhost:8000`.

   **Tip:** the `composer dev` script runs the server, queue worker, log tail, and Vite together in one command:
   ```bash
   composer dev
   ```

### Deploying to easyget.wuaze.com

The `main` branch deploys the Laravel application to `/easyget.wuaze.com/htdocs/` on the FTP server using `.github/workflows/main.yml`. Add these GitHub Actions repository secrets before pushing to `main`:

- `APP_KEY` — a persistent Laravel key generated with `php artisan key:generate --show`
- `DB_USERNAME` and `DB_PASSWORD` — the hosting provider's MySQL credentials; `DB_DATABASE` defaults to `laravel_loan_manager` (set the secret if cPanel uses a prefixed name)
- `DB_HOST` and `DB_PORT` — optional; default to `localhost` and `3306`
- `FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD` — the hosting provider's FTP credentials
- `MPESA_CONSUMER_KEY`, `MPESA_CONSUMER_SECRET`, and `MPESA_ENVIRONMENT` — optional Daraja credentials/settings (`sandbox` by default)
- `MPESA_CALLBACK_URL` — optional; defaults to `https://easyget.wuaze.com/v2/safpay/callback`
- `MPESA_INITIATOR_NAME`, `MPESA_SECURITY_CREDENTIAL`, and `MPESA_STATUS_CALLBACK_TOKEN` — required for transaction-status verification; optional status result/timeout URL secrets override the URLs derived from `APP_URL`
- `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_SCHEME`, `MAIL_FROM_ADDRESS`, and `MAIL_FROM_NAME` — optional SMTP settings
- `RECAPTCHAV3_SITEKEY` and `RECAPTCHAV3_SECRET` — optional reCAPTCHA credentials

The workflow builds the Composer and Vite assets and deploys a production `.env` with `APP_DEBUG=false`. It preserves uploaded media, profiles, and documents on the server. The workflow regenerates `.env` for each deployment, so configure M-PESA values as GitHub Actions secrets if they must persist in the deployed environment. Create the production database and run Laravel migrations from the hosting account after the first deployment; the workflow does not modify database contents.

If the site reports a missing file under `vendor/composer` (for example, `autoload_static.php`), the hosting copy of the Composer dependencies is incomplete. The FTP deploy action uses a server-side sync-state file and can skip files it believes are unchanged, even if they were later removed from the server. The workflow verifies its staged autoloader, and a new sync-state filename forces a fresh upload when recovering from missing files.

Laravel errors are written to `storage/logs/laravel.log` and mirrored to the hosting PHP error log. Keep `APP_DEBUG=false` in production; inspect either log when diagnosing a server error. Ensure `storage/` and `bootstrap/cache/` are writable by PHP.

For M-PESA, create a tenant bank account in KES, choose it as the M-PESA clearing account in tenant settings, configure the secrets above, and register the C2B callback from the same settings page. Confirmed receipts are queried through Daraja transaction status before being credited. Receipts with no unique active loan or leftover funds remain in `Needs Review`; administrators can reprocess them after correcting the member/loan or clearing-account setup.

### Notes

- **Third-party services:** M-PESA, Stripe, Razorpay, Mollie, and the SMS providers each need their own credentials in `.env`. The app uses the M-PESA sandbox by default — set `MPESA_ENVIRONMENT=production` only when going live.
- **Storage permissions:** `storage/` and `bootstrap/cache/` must be writable by the web server (e.g. `chmod -R 775 storage bootstrap/cache` on Linux/macOS).
- **Queue worker:** background jobs such as overdue-loan notifications require a running worker — `php artisan queue:work`.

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
