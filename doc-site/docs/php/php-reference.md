# PHP Reference

This page describes the PHP patterns used in HelpDesk Lite. Examples are illustrative; the running application source remains the authoritative implementation.

## Front controller and routing

The local application entry point is `backend/public/index.php`. It starts the session, defines application paths, loads helpers and classes, reads the HTTP method and request path, and dispatches requests to controllers.

A route is selected using the request method and normalized path. For example:

```php
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$path = rtrim(is_string($requestPath) ? $requestPath : '/', '/');
$path = $path === '' ? '/' : $path;
```

State-changing actions such as creating, updating, assigning, deleting, or restoring records must use POST and must validate CSRF and authorization requirements.

## Controllers

Controllers coordinate request processing. They read submitted values, validate input, check authentication and permissions, invoke models/services, and render views or redirect the browser.

Controllers should not duplicate database queries that belong in the model/data-access layer, and views should not contain SQL.

## Models and PDO database access

The application uses PDO to access MySQL. Use prepared statements for values originating from users or other external sources.

```php
$stmt = $pdo->prepare(
    'SELECT id, name, email FROM users WHERE email = :email'
);

$stmt->execute([
    'email' => $email,
]);

$user = $stmt->fetch();
```

The email is bound as a data value rather than concatenated into the SQL string. Dynamic table or column identifiers cannot be safely bound as ordinary values; use a fixed allowlist if a query needs dynamic identifiers.

The shared `Database` class creates and reuses the PDO connection. It enables exception-based error handling and disables emulated prepared statements.

## Input validation

Validation belongs on the server, even when browser-side validation is also provided. Typical checks include:

- Required values are present and within allowed lengths.
- Email addresses use a valid format.
- Priority, category, role, and status values belong to permitted sets.
- Numeric identifiers are valid before being used in lookups.
- The authenticated user is allowed to view or modify the requested record.
- Uploaded files meet the configured count, size, extension, and MIME-type requirements.

Preserve suitable submitted values when returning validation errors. Never repopulate password fields with a previously submitted password.

## HTML output escaping

Use the shared `e()` helper for untrusted values displayed in ordinary HTML text or attributes:

```php
<h1><?= e($pageTitle) ?></h1>
```

The helper uses `htmlspecialchars()` with quote handling and UTF-8. Output escaping prevents user-provided text from being interpreted as HTML in the relevant output context. It does not replace validation or prepared statements.

## Password handling

Passwords must never be stored as plain text or reversibly encrypted. Use PHP's password hashing functions:

```php
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

if (password_verify($submittedPassword, $passwordHash)) {
    // The submitted password matches the stored hash.
}
```

The database stores the resulting hash, not the original password.

## Sessions and authentication

A PHP session maintains authentication state between requests. HelpDesk Lite regenerates the session identifier after successful authentication and invalidates the authenticated session during logout. Protected routes require login, and role-restricted actions require server-side permission checks.

The local Docker configuration and InfinityFree deployment configuration are not identical. In the Docker environment, `APP_ENV` is provided through Compose. The InfinityFree copy loads its settings from `backend/config/hosting.php` through the `app_config()` accessor.

## CSRF protection

State-changing forms include a server-generated CSRF token. The server validates the submitted token before processing the action. A valid CSRF token does not prove that the user is authorized; authentication, ownership, and role checks are still required.

## Views and reusable components

Templates are located in `backend/app/Views/`. Shared layouts, partials, and components reduce repeated markup. The `View` class renders templates and shared partials.

Keep display logic in views, request coordination in controllers, and database operations in models/services.

## File uploads

The ticket attachment service validates uploaded file information before storage. The configured application limits are:

- Up to five files per ticket.
- Maximum 5 MB per file.
- PDF, PNG, JPG/JPEG, and TXT extensions with MIME-type verification.
- Server-generated random stored filenames.

The local Docker deployment stores files in the private `/var/www/uploads/ticket-attachments` volume. The InfinityFree deployment copy uses `backend/storage/ticket-attachments/` and web-server access rules to prevent direct downloads. In both cases, the attachment controller checks ticket access before serving a file.

An upload is not secure merely because the extension is allowed. Validate the PHP upload status, actual MIME type, size, generated stored name, storage result, and authorization at retrieval time.

## Transactional email

The application uses PHPMailer for authenticated SMTP. The two required application events are registration welcome email and ticket-created notification.

For Gmail SMTP, the intended settings are `smtp.gmail.com`, port `587`, and STARTTLS. A Google App Password is used where supported and configured; it is not the normal Gmail account password.

The local Docker application obtains SMTP settings from the environment. The InfinityFree deployment copy obtains them through its protected hosting configuration. Never commit actual SMTP credentials.

## Error handling

Log diagnostic details server-side and display safe messages to users. Do not expose stack traces, database credentials, SQL details, SMTP responses, or internal filesystem paths in ordinary production responses.

For local Docker debugging, inspect backend logs:

```powershell
docker compose -p helpdesk-lite logs --tail=100 backend
```

## General coding principles

- Use clear, descriptive names.
- Keep methods focused on a single responsibility.
- Reuse shared validation, authentication, and rendering logic.
- Bind external values with prepared statements.
- Escape untrusted output.
- Use POST and CSRF validation for state-changing actions.
- Enforce access rules on the server for every protected record.
- Handle expected failures without exposing sensitive details.
- Test local behavior and hosted behavior separately.
