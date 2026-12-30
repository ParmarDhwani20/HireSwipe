<?php
class View
{
    /** A full page inside the main layout. */
    public static function page(string $view, array $data = [], string $title = '', string $layout = 'main'): void
    {
        $content = self::partial($view, $data);
        $flashes = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        require ROOT . "/app/views/layout/$layout.php";
    }

    /** One view file as a string. */
    public static function partial(string $view, array $data = []): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require ROOT . "/app/views/$view.php";
        return ob_get_clean();
    }
}
