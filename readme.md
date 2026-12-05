# Cloudflare DDNS

## Database configuration

Copy `.env.example` to `.env` and set unique, strong values for `DB_ROOT_PASSWORD` and `DB_PASSWORD` before starting the services:

```sh
cp .env.example .env
docker compose up -d --build
```

`.env` is ignored by Git. The database is available to the web and worker containers on the internal Docker network and is not published on a host port.

MariaDB applies `MARIADB_USER` and password settings only when initializing an empty data directory. For an existing database, environment variables do not create the application user or rotate existing passwords. Connect using the current database administrator account, set its password to `DB_ROOT_PASSWORD`, then create the configured application user and grant it access to `DB_NAME` before switching the application to these credentials.