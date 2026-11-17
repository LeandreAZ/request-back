# SAÉ 5.REAL.01-Back - Advanced Development

Back-end and API part of Re'Quest, a treasure hunt application for the computer science department of the IUT of Reims. This repository contains the Symfony application intended for designers as well as the Web API consumed by the front-end.

## Installation / Configuration

### Prerequisites

* PHP 8.4 with extensions `zip`, `intl`, `pdo_pgsql`, `openssl`, `curl`, and `mbstring`
* Composer
* Symfony CLI
* Docker and Docker Compose

### Quick start

Copy the whole block and paste it in a terminal. It installs everything and starts the server.

To copy a block, hover it and click the copy icon in its top-right corner. This works for every command block in this README.

Linux, macOS, Git Bash:

```bash
git clone https://example.invalid
cd sae5-01-back
composer install
php bin/console importmap:install
echo "JWT_PASSPHRASE=request_dev_passphrase" >> .env.local
php bin/console lexik:jwt:generate-keypair
docker compose up -d
composer db:reset
symfony server:ca:install
composer start
```

Windows PowerShell:

```powershell
git clone https://example.invalid
cd sae5-01-back
composer install
php bin/console importmap:install
Add-Content -Path .env.local -Value "JWT_PASSPHRASE=request_dev_passphrase"
php bin/console lexik:jwt:generate-keypair
docker compose up -d
composer db:reset
composer start
```

The application is then available at https://127.0.0.1:8000. Log in with one of the test accounts listed below.

The sections that follow detail each of these steps.

### Dependencies

```bash
composer install
```

Dependencies are not versioned: `composer install` is essential after cloning, otherwise the application will not start.

Run `php bin/console importmap:install` too, after cloning and after each pull: it downloads the JavaScript and CSS of the Twig pages.

### Services

All services run as Docker containers. Start them before anything else:

```bash
docker compose up -d
```

| Service | Role | Address |
| --- | --- | --- |
| PostgreSQL | Application database server | `localhost:5432` |
| Adminer | Web interface to inspect the database | http://localhost:7080 (automatic login) |
| Mailpit | Catches the emails sent by the application | given by the command below |

To get the Mailpit address:

```bash
docker compose port mailer 8025
```

Check that the database answers:

```bash
symfony console dbal:run-sql "SELECT 1"
```

To stop the services:

```bash
docker compose down
```

### Database and test data

```bash
composer db:reset
```

This single command drops the database, recreates it, runs the migrations and loads the fixtures. Use it whenever an entity changes.

The fixtures contain two kinds of data: handwritten data covering every business rule (test accounts, one hunt per difficulty, one riddle of each type), and generated data produced by Foundry to provide realistic volume.

### API authentication (JWT)

The API authenticates its users with a JWT token. The token is signed with a private key and checked with a public key. These keys are never versioned: each developer generates their own after cloning.

First define a passphrase in `.env.local` (never in `.env`, which is versioned). The value below works as is; you may replace `request_dev_passphrase` with your own.

Linux, macOS, Git Bash:

```bash
echo "JWT_PASSPHRASE=request_dev_passphrase" >> .env.local
```

Windows PowerShell:

```powershell
Add-Content -Path .env.local -Value "JWT_PASSPHRASE=request_dev_passphrase"
```

Then generate the key pair, which uses this passphrase:

```bash
php bin/console lexik:jwt:generate-keypair
```

The keys are created in `config/jwt/` and ignored by Git. If you change the passphrase later, regenerate the keys:

```bash
php bin/console lexik:jwt:generate-keypair --overwrite
```

If the command fails on Windows with `error:80000003:system library::No such process`, PHP cannot find its OpenSSL configuration. Generate the keys with the `openssl` tool shipped with Git Bash instead, using the same passphrase as in `.env.local`:

```bash
mkdir -p config/jwt
openssl genpkey -algorithm RSA -pkeyopt rsa_keygen_bits:4096 -aes256 -pass pass:request_dev_passphrase -out config/jwt/private.pem
openssl pkey -in config/jwt/private.pem -passin pass:request_dev_passphrase -pubout -out config/jwt/public.pem
```

Without these keys, every login answers `500 Internal Server Error` ("An error occurred while trying to encode the JWT token"), even with valid credentials.

To check that authentication works, request a token with a test account (the server must be running).

Linux, macOS, Git Bash:

```bash
curl -k -X POST https://127.0.0.1:8000/api/login -H "Content-Type: application/json" -d '{"email":"contributor@example.test","password":"PlayerQuest2026!"}'
```

Windows PowerShell:

```powershell
curl.exe -k -X POST https://127.0.0.1:8000/api/login -H "Content-Type: application/json" -d '{\"email\":\"contributor@example.test\",\"password\":\"PlayerQuest2026!\"}'
```

The response contains a `token`. Send it in the `Authorization: Bearer <token>` header to call the protected routes (current participation, riddle, answers, profile).

### Running

```bash
composer start
```

## Composer Scripts

| Command | Role |
| --- | --- |
| `composer start` | Starts the development web server |
| `composer db:reset` | Recreates the database and reloads the test data |
| `composer test` | Runs all quality controls |
| `composer fix` | Runs all automatic style fixes |
| `composer test:phpcs` | Checks PHP code style (PHP CS Fixer) |
| `composer fix:phpcs` | Fixes PHP code style |
| `composer test:phpstan` | PHP static code analysis (PHPStan) |
| `composer test:twigcs` | Checks Twig template style |
| `composer fix:twigcs` | Fixes Twig template style |
| `composer test:yaml` | Checks YAML syntax of `config` files |
| `composer test:phpunit` | Prepares the test database and runs the PHPUnit tests (Docker must be running) |

## Automated Tests

PHPUnit tests live in `tests/`. They use a separate database (`app_test`) that is reset before each test, and their own token signing keys, generated in `var/jwt-test` on the first run: your development data and keys are never touched.

```bash
docker compose up -d
composer test:phpunit
```

These tests need the database, so they are not part of `composer test` nor of the CI pipeline yet.

## Code Quality

Controls are automated via GrumPHP: any commit that does not comply with style rules, contains a debugging call, or whose message does not follow conventional commit standards will be rejected. The maximum length of a commit subject is set to 150 characters, so that Conventional Commits messages stay descriptive.

