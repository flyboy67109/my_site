# My Site

The source code for [lylecrane.com](https://lylecrane.com): a personal site with a blog-style log of projects (airplane, brewing and radio), an image gallery, a contact form and a small admin area.

**Stack:** Symfony 7.4 LTS, PHP 8.5, Doctrine ORM 2.20 (attribute mappings), Twig 3, Webpack Encore, MySQL. Locally everything runs in Docker (Rocky Linux 8, Apache, PHP from the Remi repository), so nothing has to be installed on your machine except Docker and Git.

## Requirements

- [Docker Desktop](https://www.docker.com/products/docker-desktop/) (or Docker Engine) with Docker Compose v2
- Git
- About 3 GB of free disk space and a few minutes for the first image build

PHP, Composer, Node and MySQL all live inside the containers.

## Quick start

### 1. Clone the repository

```
git clone https://github.com/flyboy67109/my_site.git
cd my_site
```

### 2. Create `.env.local`

Secrets and machine-specific settings go in `.env.local`, which Git ignores. Create it in the project root:

```
APP_ENV=dev
APP_SECRET=change-me-to-any-random-string
DATABASE_URL=mysql://mysite:mysite@db:3306/lylecran_lyle
RECAPTCHA_SITE=
RECAPTCHA_KEY=
```

- The database values match the `db` service in `docker-compose.yml`. The host is `db` (the container name on Docker's network), not `localhost`.
- `RECAPTCHA_SITE` is the public site key and `RECAPTCHA_KEY` is the secret. Both can stay empty, but the contact form will then always report a reCAPTCHA failure. To try the form, put Google's published v2 test keys here (see the reCAPTCHA FAQ, under automated testing), or your own keys from the [reCAPTCHA admin console](https://www.google.com/recaptcha/admin).

### 3. Start the containers

```
docker compose up -d --build
```

The first build takes several minutes. When it finishes, `docker compose ps` should show `personal-site` (Apache and PHP) and `personal-site-db` (MySQL, healthy).

### 4. Install the PHP dependencies

```
docker compose exec web composer install
```

### 5. Build the front-end assets

```
docker compose exec web npm ci
docker compose exec -e NODE_OPTIONS=--openssl-legacy-provider web npx encore dev
```

The legacy OpenSSL flag is needed because this project uses an older Webpack 4 build with a current Node version. The result lands in `public/build/`, which is not committed.

### 6. Create the database

The migrations in `src/Migrations` record the author's own history (an older database that was renamed and moved), so they cannot build an empty database from scratch. Create the tables from the entity mappings instead, then mark the migrations as already applied:

```
docker compose exec web symfony-console.sh doctrine:schema:create
docker compose exec web symfony-console.sh doctrine:migrations:sync-metadata-storage --no-interaction
docker compose exec web symfony-console.sh doctrine:migrations:version --add --all --no-interaction
```

The site expects one row in the `config` table (the maintenance switch and the carousel setting):

```
docker compose exec db mysql -uroot -proot lylecran_lyle -e "INSERT INTO config (maintenance, carousel) VALUES (0, '[]');"
```

The repository contains no site content, since the author's data is not published, so a fresh install starts with an empty database. The admin area also needs a row in the `user` table before anyone can log in.

### 7. Open the site

Go to <http://mysite.localhost>.

Chrome, Edge and Firefox send `*.localhost` to your own machine automatically. If your browser or tool cannot resolve it, add this line to your hosts file (`C:\Windows\System32\drivers\etc\hosts` on Windows, `/etc/hosts` on macOS and Linux):

```
127.0.0.1 mysite.localhost
```

HTTPS is also served on port 443 with a self-signed certificate, so the browser will show a warning.

## Everyday commands

```
docker compose up -d                                      # start
docker compose down                                       # stop (the database volume is kept)
docker compose logs -f web                                # container output
docker compose exec web bash                              # shell inside the web container
docker compose exec web symfony-console.sh <command>      # Symfony console, run as the web server user
docker compose exec web symfony-console.sh cache:clear
docker compose exec web symfony-console.sh debug:router
docker compose exec -e NODE_OPTIONS=--openssl-legacy-provider web npx encore dev --watch
```

`symfony-console.sh` runs `bin/console` as the `apache` user, so cache files are never created with the wrong owner. Apache's own logs are in `/var/www/vhosts/mysite.localhost/logs/` inside the web container, and Symfony's are in `var/log/`.

## Tests

```
docker compose exec web vendor/bin/phpunit
```

## Debugging with Xdebug

Xdebug is installed and runs in trigger mode, so it only connects when you ask it to (the settings are in `docker/xdebug-local.ini`). To use it with PhpStorm:

1. Settings, PHP, Servers: add a server named `mysite.localhost`, host `mysite.localhost`, port `80`, with path mappings turned on. Map the project folder to `/var/www/vhosts/mysite.localhost/htdocs`.
2. Click "Start listening for PHP debug connections" and set a breakpoint.
3. Load a page with `?XDEBUG_TRIGGER=1` added to the URL.

Xdebug adds a small overhead. Set `XDEBUG_MODE: "off"` in `docker-compose.yml` (and run `docker compose up -d`) when you are not debugging.

## Configuration reference

| Variable | Set in | Purpose |
|---|---|---|
| `APP_ENV` | `.env.local` | `dev` locally. The committed default in `.env` is `prod`. |
| `APP_SECRET` | `.env.local` | Any random string. Never reuse a production value. |
| `DATABASE_URL` | `.env.local` | Database connection. The committed `.env` holds a placeholder. |
| `MAILER_DSN` | `.env` | `null://null` discards mail, which is right for local work. |
| `RECAPTCHA_SITE` | `.env.local` | reCAPTCHA v2 public site key. |
| `RECAPTCHA_KEY` | `.env.local` | reCAPTCHA v2 secret key. |

Real credentials never belong in `.env`, only in `.env.local` (or in real environment variables on a server).

## Project layout

```
assets/        Front-end source (Webpack Encore entry points)
bin/           Symfony console
config/        Framework, Doctrine, security and routing configuration
docker/        Dockerfile, Apache virtual host and helper scripts
public/        Web root (index.php, images, built assets in public/build)
src/           Controllers, entities, repositories, services, migrations, fixtures
templates/     Twig templates
tests/         PHPUnit tests
translations/  Translation files
```

## Notes for production

Production runs on shared hosting with PHP 8.5 and MySQL 5.7 (Percona). The local database container is MySQL 8.0, so avoid SQL that only exists in MySQL 8 when you write migrations.

A deploy is a pull followed by three steps on the server:

1. `git pull`
2. `composer install --no-dev --optimize-autoloader`
3. Clear Symfony's production cache (`var/cache/prod`). Production compiles each Twig template once and does not notice edits until the cache is cleared.

Production secrets live in an untracked `.env.local` on the server. Files in `public/build/` are not in Git, so rebuild them locally and upload that folder when the front-end code changes.

## Troubleshooting

- **`Environment variable not found` when clearing the cache:** the variable is missing from `.env.local`. If it is there, delete any `.env.local.php` file in the project root. Symfony reads that compiled file instead of `.env` and `.env.local` whenever it exists.
- **A 500 error mentioning `entrypoints.json`:** the assets have not been built yet (step 5).
- **Port 80 is already in use:** change `"80:80"` to `"8080:80"` in `docker-compose.yml`, run `docker compose up -d`, and browse to <http://localhost:8080>.
- **Slow pages on Windows:** Docker is slow on files in the Windows file system. Cloning into the WSL 2 file system makes it much faster.
- **A template change does not show up:** run `docker compose exec web symfony-console.sh cache:clear`.
