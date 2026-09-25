# SAÉ 5.REAL.01-Back - Advanced Development

Back-end and API part of Re'Quest, a treasure hunt application for the computer science department of the IUT of Reims. This repository contains the Symfony application intended for designers as well as the Web API consumed by the front-end.

## Installation / Configuration

### Prerequisites

* PHP 8.4 with extensions `zip`, `intl`, `pdo_pgsql`, `openssl`, `curl`, and `mbstring`
* Composer
* Symfony CLI
* Docker and Docker Compose

### Getting Started

```bash
git clone [https://example.invalid)
cd sae5-01-back
composer install

```

Dependencies are not versioned: `composer install` is essential after cloning, otherwise the application will not start.

### Running

```bash
composer start

```

The application is then accessible at https://127.0.0.1:8000.

## Composer Scripts

| Command | Role |
| --- | --- |
| `composer start` | Starts the development web server |
| `composer test` | Runs all quality controls |
| `composer fix` | Runs all automatic style fixes |
| `composer test:phpcs` | Checks PHP code style (PHP CS Fixer) |
| `composer fix:phpcs` | Fixes PHP code style |
| `composer test:phpstan` | PHP static code analysis (PHPStan) |
| `composer test:twigcs` | Checks Twig template style |
| `composer fix:twigcs` | Fixes Twig template style |
| `composer test:yaml` | Checks YAML syntax of `config` files |

## Code Quality

Controls are automated via GrumPHP: any commit that does not comply with style rules, contains a debugging call, or whose message does not follow conventional commit standards will be rejected.