#!/bin/bash
set -e

# Deux boucles indépendantes dans un seul conteneur (pas de supervisor dans
# l'image) : le consumer Messenger (emails critiques dispatchés en direct
# depuis les requêtes API) et les rappels de RDV (vérifiés périodiquement).
# Chaque `while true` relance sa commande si elle s'arrête (time-limit atteint,
# erreur transitoire...) ; `restart: unless-stopped` sur le service Docker sert
# de filet de sécurité si les deux boucles meurent en même temps.

(
  while true; do
    php bin/console messenger:consume async --time-limit=3600 --memory-limit=256M || true
  done
) &

(
  while true; do
    php bin/console app:send-appointment-reminders || true
    sleep 900
  done
) &

wait -n
exit 1
