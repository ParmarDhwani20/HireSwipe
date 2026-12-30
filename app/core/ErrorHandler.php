<?php
/** Writes real errors to storage/logs/app.log and shows users a friendly page. */
class ErrorHandler
{
    public static function register(): void
    {
        error_reporting(E_ALL);
        ini_set('display_errors', '0');
        ini_set('log_errors', '1');
        if (is_writable(ROOT . '/storage/logs')) {
            ini_set('error_log', ROOT . '/storage/logs/app.log');
        }
        set_exception_handler([self::class, 'handle']);
        register_shutdown_function(function () {
            $e = error_get_last();
            if ($e && in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
                self::show(t('error'));
            }
        });
    }

    public static function handle(Throwable $e): void
    {
        error_log($e::class . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
        $dbDown = $e instanceof PDOException && in_array((int) $e->getCode(), [1044, 1045, 1049, 2002, 2003, 2006], true);
        self::show(t($dbDown ? 'db_down' : 'error'));
    }

    public static function show(string $message, int $status = 500): void
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        if (!headers_sent()) {
            http_response_code($status);
        }
        if (isAjax()) {
            if (!headers_sent()) {
                header('Content-Type: application/json');
            }
            echo json_encode(['ok' => false, 'message' => $message]);
            return;
        }
        require ROOT . '/app/views/shared/error.php';
    }
}
