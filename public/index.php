<?php
/** Front controller: every page of HireSwipe starts here. */
require __DIR__ . '/../app/bootstrap.php';
require ROOT . '/app/routes.php';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin'); // the map service needs the origin
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob: https://tile.openstreetmap.org; "
    . "connect-src 'self' https://nominatim.openstreetmap.org; style-src 'self' 'unsafe-inline'; "
    . "object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");

Session::start();

$page = query('page') ?: (Auth::user() ? 'home' : 'welcome');
if (!isset(ROUTES[$page])) {
    ErrorHandler::show(t('page_not_found'), 404);
    exit;
}

if (isPost()) {
    Session::checkCsrf();
} elseif (in_array($page, POST_ONLY, true)) {
    redirect('home');
}

[$controller, $method, $who] = ROUTES[$page];

if ($who === 'guest' && Auth::user()) {
    redirect('home');
}
if (!in_array($who, ['guest', 'any'], true)) {
    if (!Auth::user()) {
        isAjax() ? json(['ok' => false, 'message' => t('session_expired')], 401) : redirect('signin');
    }
    if ($who !== 'user') {
        $role = Auth::role();
        if (!$role) {
            redirect('choose-role');
        }
        if ($who !== 'member' && $who !== $role) {
            redirect('home');
        }
        if (!in_array($page, FREE_PAGES, true) && !Subscription::isActive(Auth::id())) {
            isAjax() ? json(['ok' => false, 'message' => t('trial_expired')], 403) : redirect('plans');
        }
    }
}

(new $controller())->$method();
