# LoanDesk — Simple Loan Management

Laravel 9 · PHP 8.0 · MySQL/MariaDB (XAMPP). Plain Blade + CSS, Chart.js from CDN. No npm build step.

## Setup
```bash
composer install
cp .env.example .env && php artisan key:generate   # set DB_* (default: loan_management, root, no password)
php artisan migrate --seed                         # answers "yes" to demo data by default
# XAMPP: project lives in C:
mpphtdocsoan-management → open http://localhost/loan-management
# (root .htaccess routes into public/; or use: php artisan serve --port=8123)
```
Logins (seeded): `admin@example.com` / `password` (Admin) · `staff@example.com` / `password` (Staff). **Change these passwords** in Accounts & Activity.

Tests use the MySQL database `loan_management_test` (see `phpunit.xml`): `php artisan test`.

## Where the logic lives
- `app/Services/LoanCalculator.php` — reducing-balance amortization in integer cents; final installment absorbs rounding. Mirrored in JS in `resources/views/loans/form.blade.php` for the live preview.
- `app/Services/LoanService.php` — create loan, record payment, void payment, change terms. Each runs in a DB transaction with the loan row locked.
  - Payments go to the oldest unpaid installment first, interest before principal (`payment_allocations` stores the split).
  - Overpayment is rejected with a validation message.
  - Voiding keeps the payment row (with reason/user/time) and re-applies the remaining payments.
  - Changing terms on a loan with payments requires a confirmation tick; the schedule is regenerated, payments re-applied unchanged, and the old → new values are logged.
- "Overdue" is never stored: an installment is overdue when its due date has passed and it isn't fully paid. No penalties are added.
- Settings: `APP_CURRENCY` (default ₱) and `APP_TIMEZONE` (default Asia/Manila) in `.env`.

## Roles
Admin: everything. Staff: view borrowers/loans/reports/calendar and record payments; cannot create/edit loans or borrowers, void payments, or manage accounts. Nothing can be deleted through the UI.
