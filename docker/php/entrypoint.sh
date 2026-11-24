#!/bin/sh
# lancé a chaque démarrage du conteneur, avant apache
set -e

# clés jwt : créées une seule fois, elles restent dans le volume
php bin/console lexik:jwt:generate-keypair --skip-if-exists

# base remise a zéro a chaque fois avec les données de test
# schema:drop plutot que database:drop, postgres refuse de drop si adminer est connecté
php bin/console doctrine:schema:drop --full-database --force
php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
php bin/console doctrine:fixtures:load --no-interaction

# les commandes au dessus tournent en root, apache tourne en www-data
chown -R www-data:www-data var public/uploads config/jwt

exec apache2-foreground
