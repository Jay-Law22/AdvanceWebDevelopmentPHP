# Docker Commands

Run these commands from the local project root, the directory containing `compose.yaml`. They apply to the **local Docker development environment**, not to InfinityFree.

The examples use the Compose project name `helpdesk-lite` to keep container and volume names consistent with the development environment.

## Start or rebuild the application

```powershell
Set-Location F:\helpdesk-lite
docker compose -p helpdesk-lite up --build -d
```

## Check service status

```powershell
docker compose -p helpdesk-lite ps
```

The four services are:

| Service | Purpose | Local access |
|---|---|---|
| `frontend` | Nginx, browser assets, and PHP request forwarding | `localhost:8080` |
| `backend` | PHP-FPM application | Internal network |
| `db` | MySQL database | Internal network; no host port published |
| `docs` | Static MkDocs Material site | `localhost:8081` |

## View logs

```powershell
docker compose -p helpdesk-lite logs --tail=100 frontend
docker compose -p helpdesk-lite logs --tail=100 backend
docker compose -p helpdesk-lite logs --tail=100 db
docker compose -p helpdesk-lite logs --tail=100 docs
```

Follow backend logs continuously:

```powershell
docker compose -p helpdesk-lite logs -f backend
```

Use `Ctrl+C` to stop following logs. This does not stop the container.

## Rebuild the backend

After changing backend PHP files or Composer configuration:

```powershell
docker compose -p helpdesk-lite build backend
docker compose -p helpdesk-lite up -d --force-recreate backend
```

## Rebuild the frontend

After changing CSS, JavaScript, Nginx configuration, or files copied into the frontend image:

```powershell
docker compose -p helpdesk-lite build frontend
docker compose -p helpdesk-lite up -d --force-recreate frontend
```

## Rebuild the documentation

After changing `docs-site/mkdocs.yml` or Markdown files under `docs-site/docs/`:

```powershell
docker compose -p helpdesk-lite build docs
docker compose -p helpdesk-lite up -d --force-recreate docs
```

Open `http://localhost:8081/` and refresh the browser using `Ctrl+Shift+R` if cached content remains visible.

## Check MySQL tables

Use the credentials already supplied to the container. Avoid placing real passwords directly in commands that may be retained in terminal history.

```powershell
docker compose -p helpdesk-lite exec db sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" mysql -u"$MYSQL_USER" "$MYSQL_DATABASE" -e "SHOW TABLES;"'
```

## Check the database connection from PHP

```powershell
docker compose -p helpdesk-lite exec backend php -r "`$pdo = new PDO('mysql:host=' . getenv('DB_HOST') . ';port=' . getenv('DB_PORT') . ';dbname=' . getenv('DB_NAME') . ';charset=utf8mb4', getenv('DB_USER'), getenv('DB_PASSWORD')); echo 'Database connection successful' . PHP_EOL;"
```

The PowerShell backtick before `$pdo` prevents PowerShell from expanding the variable before PHP receives the command. This command is for local Docker only, where the database values are provided to the backend container through Compose.

## Run PHP syntax checks

```powershell
docker compose -p helpdesk-lite exec backend sh -c "find app public scripts -name '*.php' -print0 | xargs -0 -n1 php -l"
```

A successful lint reports `No syntax errors detected` for each checked PHP file.

## Database initialization and persistence

The local database schema is maintained in `database/schema.sql` and included by the database image's initialization process. MySQL initialization scripts run when the database data directory is first initialized. Editing the schema file does not automatically rerun initialization against an existing named volume.

Do not delete the active database volume to force initialization unless you intentionally want to destroy its data and have verified a backup. Use the migration process for subsequent schema changes.

The backend entrypoint runs `scripts/migrate.php` and retries while the database is becoming available. The migration script is intended for the local/container environment; it must not be exposed as a public web route.

## Stop the application safely

```powershell
docker compose -p helpdesk-lite down
```

This stops and removes the containers while preserving named volumes.

**Avoid `docker compose down -v`** unless you deliberately intend to delete the named volumes. That can remove the local database and stored attachments.

## Troubleshooting

### Docker cannot connect to the engine

Start Docker Desktop, wait for the engine to report that it is running, and check:

```powershell
docker info
```

### Compose cannot find the configuration file

Navigate to the project root:

```powershell
Set-Location F:\helpdesk-lite
```

### A PHP change is not appearing

Rebuild and recreate the backend service, then inspect its logs.

### A CSS or JavaScript change is not appearing

Rebuild the frontend service and hard-refresh the browser.

### The database connection fails

Check the `.env` variable names and values, confirm the database service is healthy, and inspect backend and database logs. Do not paste passwords into shared logs or support messages.

### A table is missing

Check the table list, `database/schema.sql`, and the migration state. Do not delete the database volume as an initial troubleshooting step.

## Important distinction: InfinityFree

These Docker commands do not deploy or administer the InfinityFree website. InfinityFree uses its control panel, phpMyAdmin, FTP, and its own PHP runtime. See [InfinityFree Hosting](../deployment/infinityfree.md).
