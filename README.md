# KYN Task — Laravel + Vite

Laravel 13 application with Vite, Tailwind CSS 4, and a responsive login page.

## Requirements

- PHP 8.4 (`php8.4`)
- Composer (`composer.phar` in project root)
- Node.js 18+ and npm

## Setup

```bash
# Install PHP dependencies
php8.4 composer.phar install

# Copy environment file and generate app key
cp .env.example .env
php8.4 artisan key:generate

# Configure database in .env, then run migrations
php8.4 artisan migrate

# Create a test user
php8.4 artisan tinker
# >>> \App\Models\User::factory()->create(['email' => 'admin@example.com', 'password' => 'password']);

# Install frontend dependencies and build assets
npm install
npm run dev
```

## Run the app

In one terminal:

```bash
php8.4 artisan serve
```

In another terminal:

```bash
npm run dev
```

Visit [http://127.0.0.1:8000/login](http://127.0.0.1:8000/login).

## Pages

| Route        | Description              |
|--------------|--------------------------|
| `/`          | Redirects to login/dashboard |
| `/login`     | Responsive login page    |
| `/dashboard` | Authenticated dashboard  |

All pages use Tailwind CSS responsive utilities (`sm:`, `md:`, `lg:`) for mobile-first layouts.
