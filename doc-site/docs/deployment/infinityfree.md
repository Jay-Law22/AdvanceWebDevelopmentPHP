# Deploying HelpDesk Lite on InfinityFree

## Purpose and deployment model

The assessment application is hosted at:

`https://helpdesklite.kesug.com/`

InfinityFree is a free shared PHP/MySQL hosting service. It is not a Docker host and does not provide the same SSH/CLI workflow as the local development environment.

HelpDesk Lite therefore uses two environments:

1. **Local development:** Docker Compose, Nginx, PHP-FPM, MySQL, and the MkDocs documentation service.
2. **Assessment hosting:** InfinityFree's PHP runtime, a MySQL database created through the control panel, FTP file transfer, and static documentation under `/docs/`.

The InfinityFree deployment is maintained as a separate prepared copy. Keep the original Docker project as the authoritative development environment. Do not edit the original `.env`, database volume, or Compose configuration merely to deploy the shared-hosting copy.

## Hosted URLs

| Resource | URL |
|---|---|
| Application | `https://helpdesklite.kesug.com/` |
| Documentation | `https://helpdesklite.kesug.com/docs/` |

The documentation URL is available after the static MkDocs output has been uploaded to the hosting account's `htdocs/docs/` directory.

## Hosting constraints

The free shared-hosting plan does not run this project's Docker Compose stack. The deployment workflow uses:

- InfinityFree control panel for hosting and MySQL account details.
- phpMyAdmin to import the database schema.
- FTP over explicit TLS to upload application and documentation files.
- Locally installed Composer dependencies, including the `vendor/` directory.
- A PHP configuration file for database and SMTP settings.

Do not upload Dockerfiles, Compose files, Caddy configuration, the local `.env`, or database Docker initialization files as part of the public web root.

## Hosting-copy directory structure

The website files are placed in the account's `htdocs/` directory. The prepared deployment copy is organized as follows:

```text
htdocs/
├── index.php
├── .htaccess
├── assets/
│   ├── css/
│   └── js/
├── backend/
│   ├── .htaccess
│   ├── app/
│   ├── config/
│   │   ├── hosting.php
│   │   └── .htaccess
│   ├── public/
│   ├── storage/
│   │   ├── .htaccess
│   │   └── ticket-attachments/
│   └── vendor/
└── docs/
    ├── index.html
    └── assets/
```

The root `index.php` loads the protected hosting configuration and then loads `backend/public/index.php`. The root `.htaccess` routes application paths to the front controller while allowing existing static files and directories to be served. The backend and its sensitive subdirectories have access rules to prevent direct web access.

## Database setup

1. Open the InfinityFree hosting control panel.
2. Create a MySQL database.
3. Record the exact database hostname, full database name, username, and database password supplied by the provider.
4. Open phpMyAdmin for that database.
5. Import the prepared `database/schema.infinityfree.sql` file.
6. Confirm that the expected application tables have been created.

The hosting schema is a compatibility copy of the local `database/schema.sql`. It uses a collation intended to be compatible with the hosting MySQL/MariaDB service. Keep the local schema as the source of truth and review the hosting copy whenever the database structure changes.

The application must use the database hostname supplied by the hosting control panel; do not assume it is `localhost`.

The hosted database is separate from the local Docker database. Create assessment users and synthetic tickets in the hosted application. Do not copy private development records into the assessment environment.

### Schema and migration notes

The local backend entrypoint runs `scripts/migrate.php` in the Docker environment. InfinityFree does not provide the same CLI startup process, so do not expect the Docker entrypoint or CLI migration command to run on shared hosting.

For this deployment, import the complete hosting SQL schema through phpMyAdmin. Future schema changes must be applied deliberately using a reviewed SQL migration through phpMyAdmin or another supported database administration method. Never expose the migration script as a public URL.

The assignment rubric asks for a SQL initialization file containing the structure and suitable demonstration data. The current schema creates the database structure; maintain a separate synthetic assessment-data SQL file or a documented, repeatable demonstration-data process to satisfy the demonstration-data portion of the submission. Do not include real credentials or personal data in sample SQL.

## PHP configuration

The hosting copy stores its configuration in:

`backend/config/hosting.php`

The file supplies the following values to the application:

- `APP_ENV`
- `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`
- `SMTP_HOST`, `SMTP_PORT`, `SMTP_USERNAME`, `SMTP_PASSWORD`
- `SMTP_ENCRYPTION`, `SMTP_FROM_ADDRESS`, `SMTP_FROM_NAME`

The hosting configuration is loaded before the application front controller. The InfinityFree copy uses an `app_config()` accessor to retrieve the configured values rather than depending on Docker-provided environment variables or PHP `putenv()`.

Keep this file private. It contains live credentials and must never be committed to a public GitHub repository or shared in screenshots or chat messages. The `backend/config/.htaccess` file denies direct HTTP access to the configuration directory.

## Composer dependencies

The application uses PHPMailer through Composer. Because the shared-hosting plan does not provide a normal Composer CLI workflow, install production dependencies locally using the project's `composer.json` and `composer.lock`, then upload the generated `backend/vendor/` directory.

The required autoloader is:

`backend/vendor/autoload.php`

Keep `composer.json` and `composer.lock` in the source repository so the dependency versions remain reproducible. Do not upload development dependencies unnecessarily.

## Gmail SMTP configuration

HelpDesk Lite uses PHPMailer with authenticated Gmail SMTP.

| Setting | Value |
|---|---|
| SMTP host | `smtp.gmail.com` |
| SMTP port | `587` |
| Encryption | `tls` (STARTTLS) |
| Authentication | Enabled |
| Username | Full Gmail address |
| Password | Google App Password |
| Sender address | The configured Gmail address |

Enable 2-Step Verification on the dedicated Gmail account and generate an App Password. Use the App Password rather than the normal Gmail password. Store it only in the protected hosting configuration file.

The application is designed to send:

1. A registration welcome email.
2. A ticket-created notification email.

InfinityFree documents restrictions on outbound mail and its allowed SMTP destinations can change. Verify the current hosting policy and perform an actual Gmail delivery test from the deployed application. A successful local SMTP test alone does not prove that the hosted server can deliver email.

Do not use PHP's built-in `mail()` function as a replacement for the application's authenticated PHPMailer SMTP implementation.

## Ticket attachment storage

The local Docker application stores attachments in a private upload volume. The InfinityFree deployment copy uses:

`backend/storage/ticket-attachments/`

The hosting copy of `TicketAttachmentService.php` writes files to that location. The attachment controller resolves the same storage root when serving downloads.

The storage directory has an Apache access rule to deny direct browser access. Authorized retrieval must pass through the attachment controller, which checks the user's permission to access the related ticket.

Application-level restrictions are:

- A maximum of five files per ticket.
- A maximum size of 5 MB per file.
- PDF, PNG, JPG/JPEG, and TXT file types.
- Server-generated stored filenames and MIME-type checks.

The hosting provider may impose additional upload and storage limits. The provider's limits do not replace the application's own validation. Verify upload, persistence, and authorized download behavior on the hosted website.

## Publishing the documentation site

The MkDocs source is maintained in `docs-site/` in the main project.

The documentation is built into static HTML using the existing documentation Dockerfile:

```powershell
Set-Location F:\helpdesk-lite
docker build -t helpdesk-lite-docs-export:latest .\docs-site
```

Export the generated static site from the built image into the separate hosting copy's `htdocs/docs/` directory. Upload the **contents** of that directory to the remote `/htdocs/docs/` directory using FTP. The generated site must contain `index.html` at the root of `/docs/`.

The MkDocs `site_url` is configured as:

`https://helpdesklite.kesug.com/docs/`

The application header links to `/docs/`. If the hosting domain or documentation path changes, update both the MkDocs `site_url` and the deployment header link, rebuild the documentation, and upload the updated files.

## Uploading and updating the application

Use the FTP connection details supplied by the InfinityFree control panel. Prefer explicit FTP over TLS where supported by the account settings. Upload the contents of the prepared local `htdocs/` directory into the matching remote `htdocs/` directory.

For an application update:

1. Make and test the code change in the original local Docker project.
2. Copy the approved change into the separate InfinityFree deployment copy.
3. Preserve the production `backend/config/hosting.php` file and production database.
4. Upload only the required changed files using FTP.
5. Check the affected workflow on the hosted application.

For a documentation update:

1. Edit the Markdown source in `docs-site/docs/` or `docs-site/mkdocs.yml`.
2. Rebuild the static documentation.
3. Upload the generated files to `/htdocs/docs/`.
4. Confirm the public `/docs/` page and its navigation work.

Do not replace the hosting configuration with local development values when synchronizing code.

## Initial administrator and assessment accounts

The first administrator is created through the application's `/setup/admin` workflow. That setup route closes after an administrator exists.

The production assessment environment has an administrator, a support agent, and two requester accounts. Keep their credentials private. Provide the lecturer with the account login information through the agreed assessment channel; do not publish passwords in this documentation or in GitHub.

Use synthetic ticket content and attachments for the lecturer's evaluation. Do not use private personal or operational records from the development database.

## Hosting limitations and known considerations

- InfinityFree is shared hosting, not a dedicated VPS.
- The free plan does not run the local Docker Compose services.
- The deployment requires FTP uploads and phpMyAdmin rather than the local Docker CLI workflow.
- Composer dependencies must be installed locally and uploaded.
- The PHP hosting configuration is separate from the local `.env` file.
- Storage, execution time, upload size, bandwidth, and service availability are subject to provider limits and policies.
- The free subdomain and provider-managed HTTPS are used; DuckDNS and Caddy are not part of this hosting deployment.
- The public hosting deployment must be smoke-tested separately from the local Docker application.

This deployment is intended for academic evaluation and demonstration. It is not a guarantee of uninterrupted commercial service. Maintain separate backups of the source code, production database, and ticket attachments.
