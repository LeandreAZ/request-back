# SAÉ 5.REAL.01-Back - Développement avancé

Partie back-end et API de Re'Quest, une application de chasses au trésor pour le
département informatique de l'IUT de Reims. Ce dépôt contient l'application
Symfony destinée aux concepteurs ainsi que l'API Web consommée par le front.

## Accès à la machine virtuelle (CI/CD & Runner)

La machine virtuelle héberge le GitLab Runner pour l'exécution automatique des pipelines CI/CD du projet.

### Informations de connexion

- **Adresse IP :** `10.31.32.109`
- **Utilisateur :** `sae`
- **Port SSH :** `22`
- **Clé privée :** `~/.ssh/id_rsa_sae501`

### Procédure de connexion

```bash
ssh -i ~/.ssh/id_rsa_sae501 sae@10.31.32.109
```

> **Réseau :** L'adresse IP `10.31.32.109` étant privée, la connexion nécessite d'être sur le réseau local de l'IUT ou d'avoir le VPN universitaire actif.

## Installation / Configuration

### Prérequis

- PHP 8.4 avec les extensions `zip`, `intl`, `pdo_pgsql`, `openssl`, `curl` et `mbstring`
- Composer
- Symfony CLI
- Docker et Docker Compose

### Mise en route

```bash
git clone https://example.invalid
cd sae5-01-back
composer install
```

Les dépendances ne sont pas versionnées : `composer install` est indispensable
après un clone, sinon l'application ne démarre pas.

### Démarrage

```bash
composer start
```

L'application est alors accessible sur https://127.0.0.1:8000.

## Scripts Composer

| Commande | Rôle |
|---|---|
| `composer start` | Lance le serveur web de développement |
| `composer test` | Lance tous les contrôles de qualité |
| `composer fix` | Lance toutes les corrections automatiques de style |
| `composer test:phpcs` | Vérifie le style du code PHP (PHP CS Fixer) |
| `composer fix:phpcs` | Corrige le style du code PHP |
| `composer test:phpstan` | Analyse statique du code PHP (PHPStan) |
| `composer test:twigcs` | Vérifie le style des templates Twig |
| `composer fix:twigcs` | Corrige le style des templates Twig |
| `composer test:yaml` | Vérifie la syntaxe des fichiers YAML de `config` |

## Qualité de code

Les contrôles sont automatisés par GrumPHP : un commit qui ne respecte pas les
règles de style, qui contient un appel de débogage, ou dont le message ne suit
pas la convention des commits conventionnels sera refusé.
