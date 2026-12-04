#!/bin/sh
set -eu
psql -v ON_ERROR_STOP=1 --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" <<-EOSQL
    ALTER ROLE schuman_app WITH PASSWORD '${APP_DB_PASSWORD}';
EOSQL
