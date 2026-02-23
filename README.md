# MyShortener -- URL Shortener

> A production-grade, self-hosted URL shortening service with analytics, API access, and admin panel.

## Features

- **URL shortening** with custom aliases and auto-generated short codes
- **Click analytics** with geographic (GeoIP), device, browser, OS, and referrer tracking
- **QR code generation** in PNG and SVG with customizable colors and sizes
- **REST API** with JWT and API key authentication
- **Password-protected links** with bcrypt-hashed passwords
- **Link expiration** by date and **click caps** (max clicks)
- **Rate limiting** on API endpoints with configurable daily limits per user
  - Admin users have unlimited API access
  - Individual users can be exempted from rate limits
  - Limits configurable from the admin settings panel
- **Admin panel** with user management, link management, domain management, and site settings
- **Multi-domain support** for serving short links from multiple domains
- **Dark-themed modern dashboard** with responsive design
- **Multiple deployment options** -- Docker, Docker Compose, Docker Swarm, VPS (Nginx/Apache)
- **Structured logging** with file, daily rotation, stderr, and Graylog (GELF) support
- **Multiple email drivers** -- SMTP, SendGrid, Postal (API and SMTP), log, null
- **Email verification** -- optionally require users to verify their email before login
- **Maintenance mode** -- restrict access to admins only with a single toggle

## Screenshots

| | |
|---|---|
| ![Login](docs/screenshots/login.png) | ![Dashboard](docs/screenshots/dashboard.png) |
| Login | User Dashboard |
| ![Create Link](docs/screenshots/create-link.png) | ![My Links](docs/screenshots/links.png) |
| Create Link | My Links |
| ![Admin Dashboard](docs/screenshots/admin-dashboard.png) | ![Admin Users](docs/screenshots/admin-users.png) |
| Admin Dashboard | Admin Users |
| ![Admin Settings](docs/screenshots/admin-settings.png) | ![Admin Domains](docs/screenshots/admin-domains.png) |
| Admin Settings | Admin Domains |

## Tech Stack

- **Runtime:** PHP 8.3+, Slim 4 Framework
- **Database:** MySQL 8.0+
- **Templating:** Twig 3
- **Frontend:** Vanilla JS, Chart.js for analytics graphs
- **Containerization:** Docker, Docker Compose, Docker Swarm
- **Migrations:** Phinx
- **Testing:** PHPUnit 11.5

---

## Installation

### Prerequisites

| Requirement | Version | Notes |
|---|---|---|
| PHP | 8.3+ | Extensions: pdo_mysql, mbstring, gmp, gd, intl, zip, bcmath |
| MySQL | 8.0+ | utf8mb4 charset |
| Composer | 2.x | PHP dependency manager |
| Web server | Nginx or Apache | Or Docker (includes both) |

### Option 1: Docker Compose (Recommended)

This is the fastest way to get up and running.

**1. Clone the repository:**

```bash
git clone https://github.com/your-org/url-shortener.git
cd url-shortener
```

**2. Create the environment file:**

```bash
cp .env.example .env
```

Edit `.env` and set your secrets:

```dotenv
APP_SECRET=changeme_32char_random_string   # Generate: openssl rand -hex 16
DB_PASS=your_database_password
JWT_SECRET=changeme_jwt_secret             # Generate: openssl rand -hex 16
```

**3. Build and start containers:**

```bash
# Development (with live code reload and phpMyAdmin)
make build
make up

# Production
make prod-build
make prod-up
```

**4. Import the database schema:**

```bash
make db-import
```

This creates all tables and inserts default site settings.

**5. Run database migrations:**

```bash
make migrate
```

Migrations apply incremental schema changes on top of the base schema.

**6. Create the admin user:**

```bash
make setup
```

This starts an interactive prompt for email, username, and password. The admin user is created with full privileges and a pre-verified email.

**7. Access the application:**

| Service | URL | Notes |
|---|---|---|
| Application | http://localhost:3016 | Main app |
| phpMyAdmin | http://localhost:3017 | Dev profile only (`make up-dev`) |
| MySQL | localhost:3018 | Direct database access |

### Option 2: Docker Swarm

For production deployments with replication and rolling updates.

```bash
# Initialize Swarm (if not already)
docker swarm init

# Create secrets
echo "your_app_secret" | docker secret create app_secret -
echo "your_db_password" | docker secret create db_password -
echo "your_db_root_password" | docker secret create db_root_password -
echo "your_jwt_secret" | docker secret create jwt_secret -

# Build and push the PHP image to your registry
docker build -t your-registry/shortener-php:latest -f docker/php/Dockerfile .
docker push your-registry/shortener-php:latest

# Deploy the stack
export REGISTRY=your-registry
export APP_URL=https://yourdomain.com
docker stack deploy -c docker-stack.yml shortener
```

The Swarm configuration includes:
- 2 PHP replicas with rolling updates
- 2 Nginx replicas
- Single MySQL instance pinned to a manager node
- Traefik integration for reverse proxy
- Resource limits and health checks

### Option 3: VPS with Nginx (Ubuntu/Debian)

**1. Install system dependencies:**

```bash
apt update
apt install php8.3 php8.3-fpm php8.3-mysql php8.3-mbstring php8.3-gmp \
    php8.3-gd php8.3-intl php8.3-zip php8.3-bcmath php8.3-xml \
    nginx mysql-server composer git
```

**2. Clone and install:**

```bash
cd /var/www
git clone https://github.com/your-org/url-shortener.git shortener
cd shortener
composer install --no-dev --optimize-autoloader
```

**3. Configure the environment:**

```bash
cp .env.example .env
nano .env
```

**4. Create the MySQL database:**

```bash
mysql -u root -p -e "CREATE DATABASE shortener CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p -e "CREATE USER 'shortener'@'localhost' IDENTIFIED BY 'your_password';"
mysql -u root -p -e "GRANT ALL PRIVILEGES ON shortener.* TO 'shortener'@'localhost'; FLUSH PRIVILEGES;"
```

**5. Import the schema and run migrations:**

```bash
mysql -u shortener -p shortener < resources/schema/schema.sql
php vendor/bin/phinx migrate -c phinx.php
```

**6. Create an Nginx server block** at `/etc/nginx/sites-available/shortener`:

```nginx
server {
    listen 80;
    server_name yourdomain.com;
    root /var/www/shortener/public;
    index index.php;

    charset utf-8;

    add_header X-Frame-Options "DENY" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-XSS-Protection "1; mode=block" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    gzip on;
    gzip_types text/plain text/css application/json application/javascript text/xml application/xml text/javascript image/svg+xml;

    client_max_body_size 10M;

    location ~* \.(css|js|png|jpg|jpeg|gif|ico|svg|woff|woff2|ttf|eot)$ {
        expires 30d;
        add_header Cache-Control "public, immutable";
        try_files $uri =404;
    }

    location /docs {
        try_files $uri $uri/ $uri/index.html =404;
    }

    location / {
        try_files $uri $uri/ /index.php$is_args$args;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_read_timeout 60s;
    }

    location ~ /\. { deny all; }
    location ~* (composer\.(json|lock)|\.env|phinx\.php|phpunit\.xml)$ { deny all; }
}
```

Enable and activate:

```bash
ln -s /etc/nginx/sites-available/shortener /etc/nginx/sites-enabled/
nginx -t && systemctl reload nginx
```

**7. Set permissions:**

```bash
chown -R www-data:www-data /var/www/shortener
chmod -R 755 /var/www/shortener
chmod -R 775 /var/www/shortener/tmp
chmod -R 775 /var/www/shortener/storage
chmod -R 775 /var/www/shortener/data
```

**8. Create the admin user:**

```bash
php bin/console.php app:setup
```

**9. (Optional) Add TLS with Certbot:**

```bash
apt install certbot python3-certbot-nginx
certbot --nginx -d yourdomain.com
```

**10. Set up the cron job** (see [Scheduled Tasks](#scheduled-tasks-cron)).

### Option 4: VPS with Nginx (AlmaLinux/Rocky Linux)

**1. Enable the Remi repository and install dependencies:**

```bash
dnf install -y epel-release
dnf install -y https://rpms.remirepo.net/enterprise/remi-release-$(rpm -E %rhel).rpm
dnf module reset php -y
dnf module enable php:remi-8.3 -y
dnf install -y php php-fpm php-mysqlnd php-mbstring php-gmp php-gd \
    php-intl php-zip php-bcmath php-xml php-opcache \
    nginx mysql-server git unzip
```

**2. Install Composer:**

```bash
php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
php composer-setup.php --install-dir=/usr/local/bin --filename=composer
rm composer-setup.php
```

**3. Start and enable services:**

```bash
systemctl enable --now mysqld nginx php-fpm
```

**4. Clone and install:**

```bash
cd /var/www
git clone https://github.com/your-org/url-shortener.git shortener
cd shortener
composer install --no-dev --optimize-autoloader
```

**5. Configure the environment:**

```bash
cp .env.example .env
nano .env
```

**6. Create the MySQL database:**

```bash
mysql -u root -p -e "CREATE DATABASE shortener CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p -e "CREATE USER 'shortener'@'localhost' IDENTIFIED BY 'your_password';"
mysql -u root -p -e "GRANT ALL PRIVILEGES ON shortener.* TO 'shortener'@'localhost'; FLUSH PRIVILEGES;"
```

**7. Import the schema and run migrations:**

```bash
mysql -u shortener -p shortener < resources/schema/schema.sql
php vendor/bin/phinx migrate -c phinx.php
```

**8. Configure PHP-FPM.**

Edit `/etc/php-fpm.d/www.conf` and set the user/group to `nginx`:

```ini
user = nginx
group = nginx
listen = /run/php-fpm/www.sock
listen.owner = nginx
listen.group = nginx
```

Restart PHP-FPM:

```bash
systemctl restart php-fpm
```

**9. Create an Nginx server block** at `/etc/nginx/conf.d/shortener.conf`:

```nginx
server {
    listen 80;
    server_name yourdomain.com;
    root /var/www/shortener/public;
    index index.php;

    charset utf-8;

    add_header X-Frame-Options "DENY" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-XSS-Protection "1; mode=block" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    gzip on;
    gzip_types text/plain text/css application/json application/javascript text/xml application/xml text/javascript image/svg+xml;

    client_max_body_size 10M;

    location ~* \.(css|js|png|jpg|jpeg|gif|ico|svg|woff|woff2|ttf|eot)$ {
        expires 30d;
        add_header Cache-Control "public, immutable";
        try_files $uri =404;
    }

    location /docs {
        try_files $uri $uri/ $uri/index.html =404;
    }

    location / {
        try_files $uri $uri/ /index.php$is_args$args;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php-fpm/www.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_read_timeout 60s;
    }

    location ~ /\. { deny all; }
    location ~* (composer\.(json|lock)|\.env|phinx\.php|phpunit\.xml)$ { deny all; }
}
```

Test and reload:

```bash
nginx -t && systemctl reload nginx
```

**10. Set permissions:**

```bash
chown -R nginx:nginx /var/www/shortener
chmod -R 755 /var/www/shortener
chmod -R 775 /var/www/shortener/tmp
chmod -R 775 /var/www/shortener/storage
chmod -R 775 /var/www/shortener/data
```

**11. Configure SELinux** (if enforcing):

```bash
# Allow Nginx to serve files from /var/www/shortener
semanage fcontext -a -t httpd_sys_content_t "/var/www/shortener(/.*)?"
semanage fcontext -a -t httpd_sys_rw_content_t "/var/www/shortener/(tmp|storage|data)(/.*)?"
restorecon -Rv /var/www/shortener

# Allow Nginx to connect to PHP-FPM and the network
setsebool -P httpd_can_network_connect 1
setsebool -P httpd_can_network_connect_db 1
```

**12. Open firewall ports:**

```bash
firewall-cmd --permanent --add-service=http
firewall-cmd --permanent --add-service=https
firewall-cmd --reload
```

**13. Create the admin user:**

```bash
php bin/console.php app:setup
```

**14. (Optional) Add TLS with Certbot:**

```bash
dnf install -y certbot python3-certbot-nginx
certbot --nginx -d yourdomain.com
```

**15. Set up the cron job** (see [Scheduled Tasks](#scheduled-tasks-cron)).

### Option 5: VPS with Apache

**1. Enable required modules:**

```bash
a2enmod rewrite headers
systemctl restart apache2
```

**2.** The included `.htaccess` file in `public/` handles URL rewriting. Ensure `AllowOverride All` is set in your virtual host configuration.

**3.** Follow the same clone, install, environment, database, permissions, admin setup, and cron steps from the Nginx guide above.

---

## Post-Installation Configuration

After creating the admin user and logging in, configure the application via **Admin > Settings**:

| Section | Settings |
|---|---|
| **Application** | App URL, URL mode (ROOT/PREFIX), site name, tagline, short code length, max custom alias length |
| **Link Behaviour** | Anonymous shortening toggle, anonymous link expiry, forced custom alias expiry, maintenance mode |
| **Rate Limiting** | API daily request limit for non-admin users (default: 500). Admin users and individually exempted users are unlimited. |
| **Logging** | Log level, channel (stack, single, daily, stderr, graylog, null), daily retention, Graylog GELF settings |
| **Email** | Mail driver (SMTP, SendGrid, Postal, log, null), sender address/name, email verification toggle |
| **SMTP** | Host, port, username, password, encryption (TLS/SSL/none), TLS certificate verification, self-signed certificate support |
| **Postal** | API URL, API key |
| **SendGrid** | API key |
| **Analytics** | Google Analytics measurement ID, Matomo URL and site ID |

### User Management

From **Admin > Users**, administrators can:

- **Ban/unban** users
- **Promote/demote** users to admin role (requires password confirmation)
- **Exempt users from alias expiry** -- bypass the forced custom alias expiry policy
- **Exempt users from rate limiting** -- bypass the API daily request limit
- **Delete** user accounts

---

## Environment Variables

The `.env` file contains only infrastructure secrets and connection strings. All other runtime settings are configured in the **Admin > Settings** panel after first login.

| Variable | Default | Required | Description |
|---|---|---|---|
| `APP_ENV` | `production` | No | `development` or `production` |
| `APP_SECRET` | -- | **Yes** | 32-char random secret for CSRF and encryption |
| `DB_HOST` | `mysql` | Yes | MySQL hostname |
| `DB_PORT` | `3306` | No | MySQL port |
| `DB_NAME` | `shortener` | Yes | Database name |
| `DB_USER` | `shortener` | Yes | Database username |
| `DB_PASS` | -- | **Yes** | Database password |
| `JWT_SECRET` | -- | **Yes** | Secret for HMAC-SHA256 JWT signing |
| `JWT_EXPIRY` | `3600` | No | Access token lifetime in seconds (default: 1 hour) |
| `JWT_REFRESH_EXPIRY` | `2592000` | No | Refresh token lifetime in seconds (default: 30 days) |
| `GEOIP_DB_PATH` | `/app/data/GeoLite2-City.mmdb` | No | Path to MaxMind GeoLite2 City database for geographic analytics |

---

## API Usage

Full interactive API documentation is available at `/docs` when the application is running (Swagger UI).

### Authentication

The API supports two authentication methods:

- **JWT Bearer Token** -- `Authorization: Bearer {token}`
- **API Key** -- `X-API-Key: {key}`

```bash
# Get JWT token
curl -X POST http://localhost:3016/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -d '{"login":"admin@localhost","password":"your_password"}'
```

The response includes `access_token` and `refresh_token`. Use the access token in subsequent requests.

### Create a Short Link

```bash
curl -X POST http://localhost:3016/api/v1/links \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"original_url":"https://example.com","custom_alias":"my-link"}'
```

### Get Link Analytics

```bash
curl http://localhost:3016/api/v1/links/abc123/stats?period=30d \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### Using API Keys

```bash
curl http://localhost:3016/api/v1/links \
  -H "X-API-Key: your_api_key_here"
```

Generate API keys from **Dashboard > API Keys**.

### Rate Limiting

All authenticated API endpoints are rate-limited per user. The default limit is **500 requests per day** and can be changed in **Admin > Settings > Rate Limiting**.

When the limit is exceeded, the API returns:

```
HTTP/1.1 429 Too Many Requests
Content-Type: application/problem+json
Retry-After: 86400

{
  "error": true,
  "type": "https://shortener.app/errors/rate-limited",
  "title": "Rate limit exceeded",
  "status": 429,
  "detail": "You have exceeded 500 requests. Please try again later."
}
```

**Exempt users:** Admin users are always unlimited. Individual users can be exempted by an admin via **Admin > Users**.

---

## Console Commands

All commands are run via the Symfony Console entry point:

```bash
php bin/console.php <command>

# Inside Docker:
docker compose exec php php bin/console.php <command>
```

### `app:setup` -- Create the initial admin user

Creates the initial admin account interactively or via CLI flags. Safe to run multiple times -- if any admin user already exists, it prints a notice and exits successfully.

```bash
php bin/console.php app:setup
# Or: make setup
```

**Options:**

| Flag | Default | Description |
|---|---|---|
| `--email` | _(prompted)_ | Admin email address |
| `--username` | `admin` | Admin username |
| `--password` | _(prompted)_ | Admin password (min 8 characters) |

When flags are omitted, the command prompts interactively (email is validated, password is hidden and confirmed). The created user has the `admin` role, is immediately active, and has a pre-verified email.

### `app:cleanup` -- Run scheduled maintenance

Performs all recurring maintenance tasks. Should be called on a regular schedule via cron (see [Scheduled Tasks](#scheduled-tasks-cron)).

```bash
php bin/console.php app:cleanup
# Or: make cleanup
```

**Tasks performed (in order):**

| # | Task | Details |
|---|---|---|
| 1 | Mark expired links inactive | Sets `is_active = 0` on links where `expires_at` has passed |
| 2 | Purge soft-deleted links | Permanently deletes links soft-deleted more than **30 days** ago |
| 3 | Reset rate limit counters | Removes rate limit records older than **1 day** |
| 4 | Reset API key daily counters | Resets `requests_today` to 0 when the date has rolled over |
| 5 | Purge revoked API keys | Permanently deletes API keys revoked more than **7 days** ago |

All actions are logged to the `cleanup` log channel. The command outputs a summary with counts for each step and total duration.

### `app:generate-docs` -- Generate OpenAPI documentation

Scans PHP source files for OpenAPI/Swagger annotations and produces an `openapi.yaml` specification file.

```bash
php bin/console.php app:generate-docs
# Or: make docs
```

**Output:** `docs/openapi.yaml` -- served at `/docs` when the application is running.

---

## Running Tests

```bash
make test
# Or: docker compose exec php php vendor/bin/phpunit
# Or locally: php vendor/bin/phpunit
```

Tests are organized into three suites: **Actions**, **Domain**, and **API**.

---

## Makefile Commands

| Command | Description |
|---|---|
| `make help` | Show all available make targets |
| **Docker** | |
| `make up` | Start development environment |
| `make up-dev` | Start with phpMyAdmin |
| `make down` | Stop all containers |
| `make build` | Build Docker images (no cache) |
| `make restart` | Restart all containers |
| `make logs` | Tail container logs |
| `make shell` | Open shell in PHP container |
| **Database** | |
| `make db-import` | Import schema.sql directly |
| `make migrate` | Run database migrations (Phinx) |
| `make migrate-rollback` | Rollback last migration |
| `make setup` | Create the initial admin user (interactive) |
| `make seed` | Alias for `make setup` |
| **Application** | |
| `make install` | Install Composer dependencies |
| `make test` | Run PHPUnit tests |
| `make cleanup` | Run the cleanup command |
| `make docs` | Generate OpenAPI documentation |
| `make app-logs` | Tail application logs |
| `make graylog-test` | Send test GELF message |
| **Production** | |
| `make prod-up` | Start production environment |
| `make prod-down` | Stop production environment |
| `make prod-build` | Build production images |
| **Docker Swarm** | |
| `make swarm-deploy` | Deploy to Docker Swarm |
| `make swarm-remove` | Remove from Docker Swarm |
| **Utilities** | |
| `make clean` | Clean temporary files (Twig cache, PHPUnit cache) |

---

## Scheduled Tasks (Cron)

The [`app:cleanup`](#appcleanup----run-scheduled-maintenance) command handles all recurring maintenance. It should run on a regular schedule to keep the application healthy.

**Docker (already configured):** The Docker setup includes a cron job automatically.

**VPS / bare metal:** Add to your crontab (`crontab -e`):

```
* * * * * php /var/www/shortener/bin/console.php app:cleanup >> /dev/null 2>&1
```

Or using the shorthand alias:

```
* * * * * php /var/www/shortener/bin/cleanup.php >> /dev/null 2>&1
```

---

## Project Structure

```
url-shortener/
├── bin/                    # CLI entry points (console.php, cleanup.php)
├── config/                 # App configuration (routes, container, settings, middleware)
├── database/
│   └── migrations/         # Phinx database migrations
├── docker/
│   ├── nginx/              # Nginx configuration
│   └── php/                # Dockerfile, php.ini, opcache.ini
├── docs/                   # OpenAPI spec and Swagger UI
├── public/                 # Web root (index.php, assets)
├── resources/
│   └── schema/             # Base database schema (schema.sql)
├── src/
│   ├── Action/             # Single-action controllers (ADR pattern)
│   │   ├── Admin/          # Admin panel actions
│   │   ├── Api/            # REST API actions
│   │   ├── Auth/           # Web authentication actions
│   │   ├── Dashboard/      # User dashboard actions
│   │   ├── Home/           # Homepage actions
│   │   └── Link/           # Short link redirect and password actions
│   ├── Console/            # Symfony Console commands
│   ├── Domain/             # Domain layer (entities, repositories, services)
│   ├── Factory/            # Logger and other factories
│   ├── Middleware/          # PSR-15 middleware (auth, rate limiting, CSRF, etc.)
│   ├── Responder/          # Response helpers (HTML, JSON)
│   ├── Routing/            # JWT authentication helper
│   ├── Service/            # Application services (SiteSettingsReader, etc.)
│   └── Support/            # Support classes (mail, utilities)
├── storage/
│   └── logs/               # Application log files
├── templates/              # Twig templates
├── tests/                  # PHPUnit tests
├── tmp/                    # Twig cache
├── .env.example            # Environment variable template
├── composer.json           # PHP dependencies
├── docker-compose.yml      # Development Docker Compose
├── docker-compose.prod.yml # Production Docker Compose
├── docker-stack.yml        # Docker Swarm stack
├── Makefile                # Build and management commands
├── phinx.php               # Phinx migration configuration
└── phpunit.xml             # PHPUnit test configuration
```

---

## Security

- All database queries use **PDO prepared statements** (no string interpolation)
- **CSRF protection** on all form submissions via Slim CSRF Guard
- **Rate limiting** on login, password reset, URL creation, and API endpoints
- Passwords hashed with **bcrypt** (cost 12)
- API keys stored as **SHA-256 hashes** (raw key shown only once at creation)
- IP addresses hashed for rate limiting; stored for analytics
- **Security headers** on all responses (X-Frame-Options, X-Content-Type-Options, X-XSS-Protection, Referrer-Policy)
- **JWT with HMAC-SHA256** signing for API authentication
- Session cookies are **httponly**, **secure** (in production), and **SameSite=Lax**
- Sensitive config files (.env, composer.json, phinx.php) blocked by web server rules

## License

MIT
