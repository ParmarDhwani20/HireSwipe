<?php
class Session
{
    const LIFETIME = 60 * 60 * 24 * 30; // stay signed in until sign out (A3)

    public static function start(): void
    {
        $dir = ROOT . '/storage/sessions';
        if (is_writable($dir)) {
            session_save_path($dir);
        }
        ini_set('session.gc_maxlifetime', (string) self::LIFETIME);
        ini_set('session.use_strict_mode', '1');
        session_name('hireswipe');
        session_set_cookie_params([
            'lifetime' => self::LIFETIME,
            'path'     => '/',
            'httponly' => true,
            'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'samesite' => 'Lax',
        ]);
        session_start();
        // Renew the cookie on each visit, so active users are never signed out
        setcookie(session_name(), session_id(), ['expires' => time() + self::LIFETIME] + array_diff_key(session_get_cookie_params(), ['lifetime' => 0]));
        $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    public static function csrfField(): string
    {
        return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
    }

    /** Called for every POST request before any controller runs. */
    public static function checkCsrf(): void
    {
        $sent = $_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (is_string($sent) && hash_equals($_SESSION['csrf'], $sent)) {
            return;
        }
        // PHP empties $_POST when the upload is above post_max_size
        $tooBig  = empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 1048576;
        $message = t($tooBig ? 'upload_too_big' : 'session_expired');
        if (isAjax()) {
            json(['ok' => false, 'message' => $message], 403);
        }
        flash($message, 'error');
        $page = query('page');
        redirect(isset(ROUTES[$page]) ? $page : 'signin', $page === 'setup' ? ['step' => query('step')] : []);
    }
}
