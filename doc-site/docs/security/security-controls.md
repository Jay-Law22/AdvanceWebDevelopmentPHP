# Security Controls

HelpDesk Lite applies security controls in the PHP application, database access layer, session handling, upload service, and hosting configuration. Security must be enforced on the server; hiding an interface control is not sufficient to block a direct request.

This page distinguishes controls exercised during local development from checks that still need production confirmation on InfinityFree.

## Authentication and password security

The application supports registration, login, and logout. Passwords are stored using PHP password hashes and verified with `password_verify()`; they are not stored as plain text.

The login and registration workflows regenerate the session identifier after successful authentication. Inactive accounts are prevented from using the application. Logout invalidates the authenticated session.

The initial administrator setup route is available only while the database has no administrator. Once an administrator exists, the setup workflow closes.

## Roles and authorization

The application uses three roles:

- `requester`
- `agent`
- `admin`

Public registration creates requester accounts. Agent accounts are created through administrator-controlled account management. Administrator-only operations are checked by server-side code.

Requesters are restricted to their own tickets and attachments. Agents and administrators have broader support-management permissions according to their role. Authorization checks must be enforced for every protected operation, including direct requests that bypass visible interface controls.

## Session security

The session layer configures cookie-based session behavior, strict session handling, and production-aware secure-cookie settings. Protected routes require an authenticated user. The active user's account status is checked when resolving the session user.

Confirm that the hosted application is accessed over HTTPS and that the browser receives the intended secure session cookie behavior after deployment.

## CSRF protection and HTTP methods

State-changing forms use server-generated CSRF tokens. The server checks the token before processing actions such as registration, login/logout, ticket creation, comments, assignment, administrative status changes, and ticket deletion/restoration.

Create, update, assign, delete, and restore operations use POST. GET requests must not change application state. CSRF validation is separate from authorization: both checks are required.

## SQL injection prevention

The application uses PDO prepared statements for external values. The database connection disables emulated prepared statements and uses exception-based error handling.

Do not concatenate untrusted request values into SQL. Dynamic identifiers, where unavoidable, must be selected from a fixed allowlist.

## Cross-site scripting prevention

Untrusted values are escaped before display in HTML using the shared `e()` helper, which uses `htmlspecialchars()` with quote handling and UTF-8. Validation and output escaping serve different purposes; both are necessary.

## File upload security

The ticket attachment service applies these application limits and checks:

- Maximum five files per ticket.
- Maximum 5 MB per file.
- Allowed file types: PDF, PNG, JPG/JPEG, and TXT.
- Actual MIME-type validation using file information, not only the submitted extension.
- Server-generated random storage names.
- Attachment metadata linked to the ticket and uploading user.
- Authorized retrieval through the attachment controller.

The attachment controller verifies that the authenticated user may access the ticket before returning a file. Stored files are not intended to be directly accessible through a public URL.

Local Docker storage uses a private named volume. The InfinityFree deployment copy uses `backend/storage/ticket-attachments/`, protected by Apache access rules. The hosted storage and download workflow must be included in the production smoke test.

## Secret management

- The local `.env` file contains development configuration and must not be committed.
- `.env.example` contains placeholders, not real credentials.
- InfinityFree credentials are stored in the deployment copy's protected `backend/config/hosting.php` file.
- The hosting configuration directory is protected against direct HTTP access.
- SMTP App Passwords and database passwords must not appear in GitHub, screenshots, public documentation, or logs.
- Use separate strong credentials for the production database and Gmail account.

The hosting-specific configuration file is part of the deployment package but must be excluded from public source control and handled as a secret-bearing file.

## Error handling and response headers

Detailed exception information is logged server-side rather than shown in ordinary production error responses. The local Nginx configuration also applies security-related response headers. InfinityFree uses its own web-server environment, so do not assume that the local Nginx headers automatically apply to the hosted site; verify the hosted response separately.

## Local verification already performed

The development walkthrough exercised the following controls in the local application:

- Password hashing and password verification.
- Session ID regeneration and logout invalidation.
- Inactive-account login rejection.
- CSRF rejection for tampered state-changing requests.
- Rejection of state changes through GET requests.
- HTML output escaping.
- Requester attachment ownership restrictions.
- File type, MIME, size, and maximum-count restrictions.
- Protected upload storage and persistence across backend rebuilds.

These are local test results. They should not be presented as proof that every hosted behavior has been verified.

## Production verification checklist

After deployment or a hosting update, confirm:

- The site redirects or is accessed through HTTPS.
- Login, logout, and session persistence work on the hosted domain.
- Requester, agent, and administrator permissions work as intended.
- A requester cannot view another requester's ticket or attachment by changing a URL or identifier.
- State-changing routes reject missing or invalid CSRF tokens.
- Uploads can be saved and downloaded through authorized application routes.
- Direct browser access to configuration and storage directories is denied.
- Gmail SMTP sends both required transactional messages.
- Error responses do not reveal credentials, SQL details, stack traces, or internal paths.
- Actual credentials remain outside public source control.

Disable any temporary error-display setting after troubleshooting. Never leave verbose production errors enabled for normal use.
