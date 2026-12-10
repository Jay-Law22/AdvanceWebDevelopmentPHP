<?php

declare(strict_types=1);

// Renders pages and reusable partials within the application layout.
class View
{
    // Render a page and wrap it in the shared application layout.
    public static function render(string $view, array $data = []): void
    {
        $viewPath = VIEW_PATH . '/' . $view . '.php';

        if (!is_file($viewPath)) {
            throw new RuntimeException(
                'The requested view could not be found.'
            );
        }

        // Provide default values for every page.
        $data += [
            'pageTitle' => 'HelpDesk Lite',
            'currentPath' => '/',
        ];

        // Make the supplied data available to the view template.
        extract($data, EXTR_SKIP);

        // Capture the page HTML before inserting it into the layout.
        ob_start();
        require $viewPath;
        $content = ob_get_clean();

        // Wrap the page content in the shared layout.
        require VIEW_PATH . '/layouts/app.php';
    }

    // Render a reusable component, such as a card or badge.
    public static function partial(
        string $partial,
        array $data = []
    ): void {
        $partialPath = VIEW_PATH . '/' . $partial . '.php';

        if (!is_file($partialPath)) {
            throw new RuntimeException(
                'The requested component could not be found.'
            );
        }

        // Make component data available to the partial template.
        extract($data, EXTR_SKIP);

        require $partialPath;
    }

    // Render a standalone page without the application sidebar and header.
    public static function renderAuth(string $view, array $data = []): void
    {
        $viewPath = VIEW_PATH . '/' . $view . '.php';

        if (!is_file($viewPath)) {
            throw new RuntimeException('The requested view could not be found.');
        }

        $data += [
            'pageTitle' => 'HelpDesk Lite',
        ];

        extract($data, EXTR_SKIP);

        ob_start();
        require $viewPath;
        $content = ob_get_clean();

        require VIEW_PATH . '/layouts/auth.php';
    }
}