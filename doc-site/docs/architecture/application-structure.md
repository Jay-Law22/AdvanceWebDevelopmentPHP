# Application Structure

HelpDesk Lite uses a simple PHP Model–View–Controller (MVC) architecture. Controllers coordinate requests, models perform database operations, core classes provide shared services, and views render the interface.

## Repository structure

The following is a representative structure of the local Docker project. Generated folders such as `vendor/`, `node_modules/`, and `docs-site/site/` are omitted where applicable.

```text
helpdesk-lite/
├── .env.example
├── .gitignore
├── compose.yaml
├── frontend/
│   ├── Dockerfile
│   ├── nginx.conf
│   └── public/
│       └── assets/
│           ├── css/app.css
│           └── js/app.js
├── backend/
│   ├── Dockerfile
│   ├── composer.json
│   ├── composer.lock
│   ├── php-upload.ini
│   ├── docker-entrypoint.sh
│   ├── public/index.php
│   ├── scripts/
│   │   ├── create_admin.php
│   │   ├── migrate.php
│   │   └── test_email.php
│   └── app/
│       ├── Controllers/
│       ├── Core/
│       ├── Helpers/
│       ├── Models/
│       └── Views/
├── database/
│   ├── Dockerfile
│   └── schema.sql
└── docs-site/
    ├── Dockerfile
    ├── mkdocs.yml
    └── docs/
```

The InfinityFree deployment is a **separate prepared copy**. Its web root is `htdocs/`, with the application source under `htdocs/backend/`, browser assets under `htdocs/assets/`, protected hosting configuration under `htdocs/backend/config/`, protected attachment storage under `htdocs/backend/storage/`, and the generated static documentation under `htdocs/docs/`.

## 1. Frontend

The `frontend` directory contains the local Nginx configuration and browser assets.

### `frontend/nginx.conf`

Defines the local web-server behavior, serves static assets, applies response headers, and forwards PHP application requests to the backend PHP-FPM service.

### `frontend/public/assets/css/app.css`

Contains the shared styles for the application layout, navigation, dashboard cards, ticket tables, forms, status and priority badges, responsive behavior, authentication pages, and light/dark themes.

### `frontend/public/assets/js/app.js`

Contains lightweight browser interactions such as the mobile navigation controls and theme switching. Browser-side JavaScript improves usability; it does not replace server-side validation or authorization.

Bootstrap and Bootstrap Icons are loaded by the PHP layouts. The application stylesheet supplies project-specific presentation.

## 2. Backend

The `backend` directory contains the PHP application.

### `backend/public/index.php`

Acts as the front controller. It starts the session, defines application paths, loads shared helpers and classes, reads the HTTP method and request path, and dispatches the request to the appropriate controller.

### `backend/app/Core/`

Contains shared application services:

| Class | Responsibility |
|---|---|
| `Database.php` | Creates and reuses the PDO connection |
| `Session.php` | Applies session configuration and starts sessions |
| `Auth.php` | Resolves the authenticated user and enforces login/role requirements |
| `View.php` | Renders full pages and reusable partials |
| `EmailService.php` | Sends transactional messages through PHPMailer |

### `backend/app/Helpers/`

Contains reusable functions used across controllers and views, including HTML escaping and CSRF token helpers.

### `backend/app/Controllers/`

Controllers coordinate request processing. Their responsibilities include reading request data, validating values, checking authentication and permissions, invoking models/services, and rendering or redirecting responses.

The application includes controllers for authentication, dashboard, ticket listing and creation, ticket details, team inbox, user administration, administrator ticket management, initial administrator setup, and attachment download.

### `backend/app/Models/`

Models and related services perform database operations. Examples include `User.php`, `Ticket.php`, and `TicketAttachmentService.php`.

### `backend/app/Views/`

Contains PHP templates rendered by the `View` class.

| Folder | Responsibility |
|---|---|
| `layouts/` | Shared full-page layouts |
| `partials/` | Header, sidebar, and reusable page sections |
| `components/` | Alerts, field errors, badges, statistics cards, and ticket table components |
| `dashboard/` | Dashboard page |
| `tickets/` | Ticket list, creation, and detail pages |
| `team/` | Team inbox and user-management pages |
| `admin/` | Administrator ticket-management page |
| `auth/` | Login, registration, and initial administrator setup |
| `pages/` | General pages such as not-found |

## 3. Database design

The current schema defines seven tables:

| Table | Purpose |
|---|---|
| `users` | User identities, password hashes, roles, and account status |
| `tickets` | Support requests, ownership, assignment, priority, status, and soft-deletion fields |
| `ticket_comments` | User comments associated with tickets |
| `activity_logs` | Application activity associated with actors and tickets |
| `admin_audit_logs` | Administrative action records |
| `ticket_attachments` | Attachment metadata linked to tickets and uploading users |
| `schema_migrations` | Applied database migration identifiers |

The schema contains primary keys, unique constraints, indexes, and foreign-key relationships. The submitted ERD should be kept consistent with the actual SQL schema.

Two schema files serve different environments:

- `database/schema.sql` is the local MySQL 8.4 initialization schema.
- `database/schema.infinityfree.sql` is the hosting-compatible copy used for the InfinityFree database import.

The hosting copy uses a compatible collation. When the source schema changes, review and regenerate the hosting copy rather than allowing the two files to drift.

The initialization schema creates the database structure and records the migrations represented in that schema. It does not itself create the live evaluation accounts or a complete set of sample tickets. The rubric's demonstration-data requirement must be addressed with synthetic data in the submitted assessment SQL or another clearly documented demonstration-data procedure.

## 4. Local Docker services

The local Compose application contains four services:

| Service | Responsibility | Local access |
|---|---|---|
| `frontend` | Nginx and browser assets; forwards application requests | `http://localhost:8080/` |
| `backend` | PHP-FPM application | Internal Docker network |
| `db` | MySQL database | Internal Docker network; no published host port |
| `docs` | Static MkDocs Material site served by Nginx | `http://localhost:8081/` |

Persistent named volumes store the local database data and ticket uploads. Rebuilding a container does not intentionally remove those volumes.

## 5. InfinityFree hosting architecture

InfinityFree is a shared PHP/MySQL hosting environment, not a Docker host. The deployed copy uses the PHP runtime supplied by the hosting provider, a MySQL database created in its control panel, and static files served from `htdocs/`.

The hosting copy loads database and SMTP settings from a protected PHP configuration file because the deployment cannot rely on the Docker environment-variable setup. The hosting copy uses an application configuration accessor rather than `getenv()`/`putenv()` for those settings.

Ticket attachments are stored in the hosting copy under `backend/storage/ticket-attachments/`, protected by web-server access rules, and served only through the authenticated attachment controller after ticket authorization checks.

The documentation is generated as static HTML and published under `htdocs/docs/`.

See [InfinityFree Hosting](../deployment/infinityfree.md) for deployment and maintenance procedures.

## Request flow

A typical local request follows this sequence:

1. The browser sends an HTTP request to Nginx.
2. Nginx serves static assets or forwards the application request to PHP-FPM.
3. `backend/public/index.php` identifies the route.
4. The relevant controller checks the method, input, authentication, and authorization.
5. A model or service is called when database, email, or attachment work is required.
6. The view renders the response.
7. PHP-FPM and Nginx return the response to the browser.

On InfinityFree, Apache/shared hosting invokes PHP directly through the root `index.php` entry point and rewrite rules. Docker Nginx and PHP-FPM are not part of that production hosting path.

## Container build behavior

The Dockerfiles copy application source into images. Changes to PHP, CSS, JavaScript, Nginx configuration, or documentation source may therefore require rebuilding the relevant image.

See [Docker Commands](../development/docker-commands.md).
