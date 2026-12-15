# ITAMS – ITMS Asset Management System

Laravel 11 + Filament 3 application for IT asset, service and ticket management.

## Run locally with Docker

Two containers:

| Container   | What runs inside                                                  | Host port |
|-------------|-------------------------------------------------------------------|-----------|
| `itams-app` | nginx + PHP 8.3-FPM (Filament), queue worker, scheduler (supervisord) | `8080`    |
| `itams-db`  | MariaDB 11.4 (MySQL-compatible)                                   | `3307`    |

### Requirements

- Docker Desktop (on Windows, with the WSL 2 backend) or Docker Engine with Compose v2
- From the team lead, shared privately (neither is in this repository):
  - the database dump (`.sql` or `.sql.gz`)
  - the production `APP_KEY`

### First start

1. Put the database dump in `docker/mysql/init/`, for example:

   ```
   docker/mysql/init/isd03212026.sql
   ```

   It is imported automatically the first time the database container starts.
   The folder is gitignored so the dump is never pushed.

2. Create your `.env`:

   ```bash
   cp .env.example .env        # PowerShell: Copy-Item .env.example .env
   ```

   Then set **`APP_KEY`** to the key of the server the dump came from (ask the team lead).
   User names are encrypted with it: without it the app runs, but names show as
   `eyJpdiI6...`. Share the key privately, like the dump; never commit it.

   The other defaults work as-is for local use. Change `DB_PASSWORD` / `DB_ROOT_PASSWORD`
   for anything beyond your own machine.

3. Build and start:

   ```bash
   docker compose up -d --build
   ```

   The first start takes a few minutes while the image builds and the dump is imported.
   If `APP_KEY` is empty, a new one is generated into your `.env` (names from the dump
   will then not decrypt).

4. Open http://localhost:8080 and sign in with an existing account.

### Create a local admin account

Microsoft sign-in needs Azure credentials and a registered redirect URL, so locally
it is easier to create your own admin:

```bash
docker compose exec app php artisan make:filament-user
docker compose exec app php artisan shield:super-admin --user=<new user id>
```

### Everyday commands

```bash
docker compose ps                      # status
docker compose logs -f app             # nginx / PHP / queue logs
docker compose up -d --build           # rebuild after code changes
docker compose exec app php artisan migrate   # run new migrations
docker compose exec app sh             # shell in the app container
docker compose down                    # stop (data is kept)
```

**Edit code without rebuilding (optional):** mount your code into the container.
PHP/Blade changes then show on refresh, but on Windows pages get slower (~1.4 s);
see the notes in `docker-compose.dev.yml`.

```bash
docker compose -f docker-compose.yml -f docker-compose.dev.yml up -d
docker compose up -d                   # back to normal mode
```

### Re-import the database from scratch

The dump is only imported when the database volume is empty. To start over
(this **deletes** the local database and uploaded files):

```bash
docker compose down -v
docker compose up -d
```

### Connect with MySQL Workbench / DBeaver

| Setting  | Value                                  |
|----------|----------------------------------------|
| Host     | `127.0.0.1`                            |
| Port     | `3307` (`DB_FORWARD_PORT`)             |
| User     | `DB_USERNAME` from `.env` (or `root`)  |
| Password | `DB_PASSWORD` (or `DB_ROOT_PASSWORD`)  |
| Database | `DB_DATABASE` (`isd`)                  |

### Notes

- **`port is already allocated`?** Another app already uses that port. In `.env`, change
  `APP_PORT` (and `APP_URL` to match) or `DB_FORWARD_PORT`, then run `docker compose up -d`.
- **Mail** is set to `log` in `.env.example`. Ticket notifications are emailed to the
  users in the database, so keep it that way unless you mean to send real mail.
  Messages appear in `storage/logs/laravel.log` inside the container.
  On a real server, set `MAIL_FROM_ADDRESS` to the ticketing mailbox: it is the sender of ticket emails.
- **Names show as `eyJpdiI6...`?** Your `APP_KEY` is not the one the data was encrypted with.
  Put the production key in `APP_KEY`, move your current key to `APP_PREVIOUS_KEYS`
  (so accounts you created locally still decrypt), then `docker compose restart app`.
- **Uploaded files** from production (`storage/app/public`) are not part of the dump.
  Copy them in with `docker cp <folder>/. itams-app:/var/www/html/storage/app/public/`.
- **Times look off by a few hours?** Set `APP_TIMEZONE` in `.env` to match the production server
  (for example `Asia/Manila`), then `docker compose restart app`.
