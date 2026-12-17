# Loki website

This repository contains the website for Loki, a software company based in Nairobi, Kenya.

Loki builds thoughtful software products and digital experiences for people and businesses. The website is built as a Laravel application with an Inertia React frontend, server-side rendering, PrimeReact, and Tailwind CSS.

## Stack

- Laravel 13
- PHP 8.4+
- Inertia.js 2 with React 18
- Vite 8
- PrimeReact 10 and PrimeIcons
- Tailwind CSS 3 with the PrimeUI plugin
- MySQL 8.4+ for application data
- Node.js 22 for frontend builds and Inertia SSR

## Requirements

Install the following tools before setting up the project:

- PHP 8.4 or newer
- Composer 2
- Node.js 22 or newer
- npm
- MySQL 8.4 or newer

Docker is also supported for running the application and its Inertia SSR server together.

## Local setup

Clone the repository and install the application dependencies:

```bash
git clone git@github.com:jamesmukumu/loki.git
cd loki
composer install
npm install
```

Create the local environment file and generate the application key:

```bash
cp .env.example .env
php artisan key:generate
```

Create a MySQL database named `loki` with the `utf8mb4` character set. Update the database credentials in `.env` (`DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=loki`), then run the migrations:

```bash
php artisan migrate
```

## Development

Start the Laravel server and Vite development server with:

```bash
composer run dev
```

To build the browser and server-side rendered bundles:

```bash
npm run build
```

To build the bundles and start the Inertia SSR server:

```bash
composer run ssr
```

The SSR server listens on port `13714` by default. Laravel uses `INERTIA_SSR_URL` to connect to it.

## Docker

Build the production image:

```bash
docker build -t loki-website .
```

Run it with the required application environment variables, including `APP_KEY` and the MySQL connection values. The MySQL host must be reachable from inside the container; use `host.docker.internal` for a host-managed database on Docker Desktop:

```bash
docker run --env-file .env -p 8500:8000 loki-website
```

The container starts Laravel and the Inertia SSR server together. Its health check verifies both the Laravel `/up` endpoint and the SSR server.

The production deployment workflow syncs the application to `/opt/loki` on the VPS. It exposes Loki on VPS port `8500` and maps that to the container's internal port `8000`. The Docker image uses `/var/www/html` as its internal application directory. Keep the production `.env` at `/opt/loki/.env`; it is preserved during deployments.

Provision the VPS directory once before the first deployment:

```bash
sudo mkdir -p /opt/loki
sudo chown -R deploy:deploy /opt/loki
sudo usermod -aG docker deploy
```

Log out and back in as `deploy`, then confirm Docker can run without `sudo`:

```bash
docker ps
```

## Testing

Run the application test suite with:

```bash
php artisan test --compact
```

The default test suite uses SQLite in memory. CI also checks MySQL 8.4 compatibility against an isolated `loki_test` database, covering model casts, migrations, authentication, sessions, queues, enquiries, contacts, and partners.

The GitHub Actions workflow also installs dependencies, builds the client and SSR bundles, runs the tests, and checks that the Inertia SSR server starts successfully.

## Branch and merge policy

The `master` branch is protected. Changes should be made on a feature branch and submitted through a pull request. The CI workflow must pass before merging, and merges are performed using squash merge.

Direct pushes, force pushes, branch deletion, merge commits, and rebase merges are disabled by the repository ruleset.

## License

This project is proprietary software belonging to Loki. Contact the Loki team before copying, distributing, or reusing any part of the application.
