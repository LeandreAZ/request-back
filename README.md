# SAÉ 5.REAL.01-Back - Advanced Development

Back-end and API part of Re'Quest, a treasure hunt application for the computer science department of the IUT of Reims. This repository contains the Symfony application intended for designers as well as the Web API consumed by the front-end.

## Installation / Configuration

### Prerequisites

* PHP 8.4 with extensions `zip`, `intl`, `pdo_pgsql`, `openssl`, `curl`, and `mbstring`
* Composer
* Symfony CLI
* Docker and Docker Compose (on Windows and macOS: Docker Desktop)

### Quick start

> **Start Docker first.** On Windows and macOS, open Docker Desktop and wait until it says it is running. Otherwise `docker compose up -d` fails and the database cannot be created.

Copy the whole block and paste it in a terminal. It installs everything and starts the server. The same block works in every terminal: PowerShell, Git Bash, Linux and macOS.

To copy a block, hover it and click the copy icon in its top-right corner. This works for every command block in this README.

```bash
git clone https://example.invalid
cd sae5-01-back
composer install
composer jwt:keys
docker compose up -d
composer db:reset
symfony server:ca:install
composer start
```

The first install and the first page can take a few minutes on Windows: this is normal, the following pages are fast.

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

Generate the key pair:

```bash
composer jwt:keys
```

The keys are protected by a passphrase. In development, it is already defined in `.env.dev`, so there is nothing to configure. To use your own, add a `JWT_PASSPHRASE=...` line to `.env.local`, then regenerate the keys as explained below. On Windows PowerShell 5, do not create this file with `echo ... >> .env.local`: it writes in UTF-16, which Symfony cannot read. Use `Add-Content` or an editor instead.

This command works the same way on Linux, macOS and Windows. On Windows, PHP often cannot find its OpenSSL configuration and fails with `error:80000003:system library::No such process`: the command avoids this by pointing PHP to the minimal configuration shipped in `config/openssl.cnf`.

The keys are created in `config/jwt/` and ignored by Git. If you change the passphrase later, delete the `config/jwt/` folder and run `composer jwt:keys` again.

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

## Run with Docker

Docker can also run the whole project, back and front, with nothing else installed than Docker and Git. The code is copied into the images: this is meant to launch the finished app, not to develop on it.

Clone both repositories in the same folder:

```bash
git clone https://example.invalid
git clone https://example.invalid
cd sae5-01-back
docker compose up --build
```

The first build takes a few minutes. Then:

| Service | Address                |
| ------- | ---------------------- |
| Front   | http://localhost:8080  |
| API     | http://localhost:8000  |
| Studio  | http://localhost:8000  |
| Adminer | http://localhost:7080  |

* The database is reset with the test data at every start: everything created in the app is lost when the stack restarts.
* The JWT keys are created at the first start and kept in a Docker volume.
* It works the same on a server: replace `localhost` with the address of the server. The front forwards its API calls to the back itself, so nothing has to be configured.
* A change in the code is only visible after a new `docker compose up --build`.
* If the front repository is cloned somewhere else, set its path in `FRONT_PATH` before starting, for example `FRONT_PATH=../my-front docker compose up --build`.

## Composer Scripts

| Command | Role |
| --- | --- |
| `composer start` | Starts the development web server |
| `composer jwt:keys` | Generates the JWT signing keys (also works on Windows) |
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

