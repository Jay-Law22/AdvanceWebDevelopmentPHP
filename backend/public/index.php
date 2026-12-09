<?php

declare(strict_types=1);

date_default_timezone_set('America/Jamaica');

require_once __DIR__ . '/../app/Core/Session.php';

Session::start();

// Define the application and view directories.
define('APP_ROOT', dirname(__DIR__) . '/app');
define('VIEW_PATH', APP_ROOT . '/Views');

// Load shared helpers and the PHP view renderer.
require_once APP_ROOT . '/Helpers/functions.php';
require_once APP_ROOT . '/Core/View.php';
require_once APP_ROOT . '/Core/Database.php';
require_once APP_ROOT . '/Models/User.php';
require_once APP_ROOT . '/Core/Auth.php';

// Load the controllers used by the application.
require_once APP_ROOT . '/Controllers/DashboardController.php';
require_once APP_ROOT . '/Controllers/TicketController.php';
require_once APP_ROOT . '/Controllers/CreateTicketController.php';
require_once APP_ROOT . '/Controllers/TeamInboxController.php';
require_once APP_ROOT . '/Controllers/TicketDetailsController.php';
require_once APP_ROOT . '/Controllers/AuthController.php';
require_once APP_ROOT . '/Controllers/UserManagementController.php';
require_once APP_ROOT . '/Controllers/InitialAdminSetupController.php';
require_once APP_ROOT . '/Controllers/AdminTicketManagementController.php';
require_once APP_ROOT . '/Controllers/TicketAttachmentController.php';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

$requestPath = parse_url(
    $_SERVER['REQUEST_URI'] ?? '/',
    PHP_URL_PATH
);

$path = rtrim(
    is_string($requestPath) ? $requestPath : '/',
    '/'
);

$path = $path === '' ? '/' : $path;

try {
    $authController = new AuthController();

    // Always allow the dedicated first-administrator setup route.
    // The controller itself permanently closes setup after an admin exists.
    if (in_array($path, ['/setup/admin', '/setup/admin/'], true)) {
    (new InitialAdminSetupController())->index();
    exit;
    }

    // No administrator exists: require initial setup before the rest
    // of the application's routes can be accessed.
    $setupUserModel = new User(Database::connection());

    if (!$setupUserModel->hasAdministrator()) {
    header('Location: /setup/admin', true, 303);
    exit;
    }

    // Public authentication routes.
    if ($method === 'GET' && $path === '/login') {
        $authController->loginForm();
        exit;
    }

    if ($method === 'POST' && $path === '/login') {
        $authController->login();
        exit;
    }

    if ($method === 'GET' && $path === '/register') {
        $authController->registerForm();
        exit;
    }

    if ($method === 'POST' && $path === '/register') {
        $authController->register();
        exit;
    }

    if ($method === 'POST' && $path === '/logout') {
        $authController->logout();
        exit;
    }

    // All application pages below this point require authentication.
    Auth::requireLogin();

    // Display the dashboard.
    if (
        $method === 'GET' &&
        in_array($path, ['/', '/dashboard'], true)
    ) {
        (new DashboardController())->index();
        exit;
    }

    // Display and filter the ticket list.
    if ($method === 'GET' && $path === '/tickets') {
        (new TicketController())->index();
        exit;
    }

    // Create ticket form.
    if (
        in_array($method, ['GET', 'POST'], true) &&
        $path === '/tickets/new'
    ) {
        (new CreateTicketController())->create();
        exit;
    }

    if (
    $method === 'GET'
    && preg_match(
    '#^/tickets/attachments/([1-9]\d*)/download$#',
    $path,
    $matches
    ) === 1
    ) {
    (new TicketAttachmentController())->download((int) $matches[1]);
    exit;
    }

    // Display a single ticket by its public ticket number.
    if (
        $method === 'GET'
        && preg_match('#^/tickets/(HD-\d{6,})$#', $path, $matches)
    ) {
        (new TicketDetailController())->show($matches[1]);
        exit;
    }

    // Update ticket status and priority.
    if (
        $method === 'POST'
        && preg_match('#^/tickets/(HD-\d{6,})/update$#', $path, $matches)
    ) {
        (new TicketDetailController())->update($matches[1]);
        exit;
    }

    // Display a specific ticket using its ticket number.
    if (
        $method === 'GET' &&
        preg_match('#^/tickets/([^/]+)$#', $path, $matches) === 1
    ) {
        (new TicketDetailsController())->show(
            rawurldecode($matches[1])
        );
        exit;
    }


    // Display the team inbox and its queue filters.
    if ($method === 'GET' && $path === '/team') {
        (new TeamInboxController())->index();
        exit;
    }

    // Add a public comment or internal note to a ticket.
    if (
        $method === 'POST'
        && preg_match('#^/tickets/(HD-\d{6,})/comments$#', $path, $matches)
    ) {
        (new TicketDetailController())->addComment($matches[1]);
        exit;
    }

    // Assign a ticket to an agent/admin or remove its assignment.
    if (
        $method === 'POST'
        && preg_match('#^/tickets/(HD-\d{6,})/assign$#', $path, $matches)
    ) {
        (new TicketDetailController())->assign($matches[1]);
        exit;
    }

    // Show account management to administrators.
    if ($method === 'GET' && $path === '/admin/users') {
        (new UserManagementController())->index();
        exit;
    }

    // Create a support-agent account.
    if ($method === 'POST' && $path === '/admin/agents') {
        (new UserManagementController())->createAgent();
        exit;
    }

    // Change a user account's status (administrator only).
    if ($method === 'POST' && $path === '/admin/users/status') {
    (new UserManagementController())->changeStatus();
    exit;
    }

    // Administrator ticket-management page.
    if ($method === 'GET' && $path === '/admin/tickets') {
        (new AdminTicketManagementController())->index();
        exit;
    }

    // Soft-delete a ticket.
    if ($method === 'POST' && $path === '/admin/tickets/delete') {
        (new AdminTicketManagementController())->delete();
        exit;
    }

    // Restore a soft-deleted ticket.
    if ($method === 'POST' && $path === '/admin/tickets/restore') {
        (new AdminTicketManagementController())->restore();
        exit;
    }

    // Return a 404 for any unsupported route.
    http_response_code(404);

    View::render('pages/not-found', [
        'pageTitle' => 'Page not found | HelpDesk Lite',
        'currentPath' => $path,
    ]);
} catch (Throwable $exception) {
    // Keep technical details in server logs, not in browser output.
    error_log((string) $exception);

    http_response_code(500);

    echo '<!doctype html>';
    echo '<html lang="en"><meta charset="utf-8">';
    echo '<title>Application error</title>';
    echo '<body style="font-family:sans-serif;padding:2rem">';
    echo '<h1>Something went wrong</h1>';
    echo '<p>Please try again later.</p>';
    echo '</body></html>';
}