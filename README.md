# SAÉ 5.REAL.01-Back - Advanced Development

Back-end and API part of Re'Quest, a treasure hunt application for the computer science department of the IUT of Reims. This repository contains the Symfony application intended for designers as well as the Web API consumed by the front-end.

## Installation / Configuration

### Prerequisites

* PHP 8.4 with extensions `zip`, `intl`, `pdo_pgsql`, `openssl`, `curl`, and `mbstring`
* Composer
* Symfony CLI
* Docker and Docker Compose

### Quick start

```bash
git clone https://example.invalid
cd sae5-01-back
composer install
echo "JWT_PASSPHRASE=choose_your_own_passphrase" >> .env.local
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

### Services

All services run as Docker containers. Start them before anything else:

```bash
docker compose up -d
```

| Service | Role | Address |
| --- | --- | --- |
| PostgreSQL | Application database server | `localhost:5432` |
| Adminer | Web interface to inspect the database | http://localhost:7080 (automatic login) |
| Mailpit | Catches the emails sent by the application | run `docker compose port mailer 8025` to get the address |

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

First define a passphrase of your choice in `.env.local` (never in `.env`, which is versioned):

```bash
echo "JWT_PASSPHRASE=choose_your_own_passphrase" >> .env.local
```

Then generate the key pair, which uses this passphrase:

```bash
php bin/console lexik:jwt:generate-keypair
```

The keys are created in `config/jwt/` and ignored by Git. If you change the passphrase later, regenerate the keys:

```bash
php bin/console lexik:jwt:generate-keypair --overwrite
```

To check that authentication works, request a token with a test account:

```bash
curl -X POST https://127.0.0.1:8000/api/login -k -H "Content-Type: application/json" -d '{"email":"contributor@example.test","password":"Player2026!"}'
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

## Code Quality

Controls are automated via GrumPHP: any commit that does not comply with style rules, contains a debugging call, or whose message does not follow conventional commit standards will be rejected. The maximum length of a commit subject is set to 150 characters, so that Conventional Commits messages stay descriptive.

