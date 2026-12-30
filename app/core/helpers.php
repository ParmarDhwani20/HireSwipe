<?php
/** Short helper functions used across the app. */

function config(string $key)
{
    static $config = null;
    if ($config === null) {
        $file = ROOT . '/config/config.php';
        $config = require is_file($file) ? $file : ROOT . '/config/config.example.php';
    }
    return $config[$key] ?? null;
}

/** Text from app/lang/en.php */
function t(string $key, ...$args)
{
    static $lang = null;
    $lang ??= require ROOT . '/app/lang/en.php';
    $text = $lang[$key] ?? $key;
    return $args && is_string($text) ? vsprintf($text, $args) : $text;
}

/** Escape output. Every value printed in a view goes through this (stops XSS). */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $page, array $params = []): string
{
    return 'index.php?' . http_build_query(['page' => $page] + $params);
}

function fileUrl(string $kind, int $id, string $path = ''): string
{
    // The hash changes when the file changes, so browsers never show an old picture
    return url('file', ['kind' => $kind, 'id' => $id, 'v' => substr(md5($path), 0, 6)]);
}

function asset(string $path): string
{
    return "assets/$path?v=" . @filemtime(ROOT . "/public/assets/$path");
}

function redirect(string $page, array $params = []): void
{
    header('Location: ' . url($page, $params));
    exit;
}

function isPost(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

function isAjax(): bool
{
    return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
}

function post(string $key): string
{
    return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
}

function query(string $key): string
{
    return is_string($_GET[$key] ?? null) ? trim($_GET[$key]) : '';
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'][] = ['message' => $message, 'type' => $type];
}

function json(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

/** Answer an action: JSON for JavaScript requests, message + redirect otherwise. */
function finish(bool $ok, string $message, array $back, array $extra = []): void
{
    if (isAjax()) {
        json(['ok' => $ok, 'message' => $message] + $extra);
    }
    flash($message, $ok ? 'success' : 'error');
    redirect(...$back);
}

function money($amount): string
{
    return config('currency') . number_format((float) $amount);
}

function years($n): string
{
    return (int) $n === 0 ? 'No experience' : $n . ((int) $n === 1 ? ' year' : ' years');
}

function sizeText(int $bytes): string
{
    return $bytes >= 1048576 ? round($bytes / 1048576, 1) . ' MB' : max(1, (int) round($bytes / 1024)) . ' KB';
}

/** A time tag in UTC. app.js rewrites it in the user's local time. */
function timeTag(string $utc): string
{
    $iso = str_replace(' ', 'T', $utc) . 'Z';
    return '<time datetime="' . e($iso) . '">' . e($utc) . ' UTC</time>';
}

/** Escape % and _ so a search for them is taken literally. */
function likeTerm(string $q): string
{
    return '%' . addcslashes($q, '%_\\') . '%';
}

/** One 3D icon from public/assets/icons3d. The two arrows are plain line shapes. */
function icon(string $name, string $class = ''): string
{
    if (!str_starts_with($name, 'chevron')) {
        return '<img class="i3 ' . e($class) . '" src="' . asset('icons3d/' . $name . '.webp') . '" alt="" width="224" height="224" draggable="false">';
    }
    return '<svg class="icon" aria-hidden="true"><use href="assets/icons.svg#' . e($name) . '"/></svg>';
}

/** Label of a field on a form. $form is employer, seeker or job. */
function fieldLabel(string $key, string $form): string
{
    $labels = t('labels');
    return $labels[$form][$key] ?? $labels[$key] ?? ucfirst(t('fields')[$key][1]);
}
