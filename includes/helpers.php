<?php

declare(strict_types=1);

function app_url(string $path = ''): string
{
    $base = rtrim((string) env('APP_URL', ''), '/');
    $path = ltrim($path, '/');
    return $path === '' ? $base : $base . '/' . $path;
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['_flash'][$key] = $message;
        return null;
    }
    $val = $_SESSION['_flash'][$key] ?? null;
    unset($_SESSION['_flash'][$key]);
    return $val;
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function post_int(string $key, int $default = 0): int
{
    return isset($_POST[$key]) ? (int) $_POST[$key] : $default;
}

function get_int(string $key, int $default = 0): int
{
    return isset($_GET[$key]) ? (int) $_GET[$key] : $default;
}

/** Plain text from notice body (strips legacy/import HTML). */
function notice_message_plain(?string $raw): string
{
    $raw = (string) $raw;
    if ($raw === '') {
        return '';
    }
    $raw = preg_replace('/<br\s*\/?>\s*/i', "\n", $raw);
    $raw = preg_replace('/<\/p>\s*<p[^>]*>/i', "\n\n", $raw);
    $raw = preg_replace('/<\/?p[^>]*>/i', "\n", $raw);
    $raw = strip_tags($raw);
    $raw = html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $raw = preg_replace("/[ \t]+\n/", "\n", $raw);
    $raw = preg_replace("/\n{3,}/", "\n\n", $raw);

    return trim($raw);
}

/** Safe HTML for notice body (paragraph breaks, no raw tags). */
function notice_message_html(?string $raw): string
{
    $text = notice_message_plain($raw);

    return $text === '' ? '' : nl2br(e($text), false);
}

function notice_message_preview(?string $raw, int $maxLen = 120): string
{
    $plain = notice_message_plain($raw);
    if ($plain === '') {
        return '';
    }
    if (mb_strlen($plain) <= $maxLen) {
        return $plain;
    }

    return mb_substr($plain, 0, $maxLen) . '…';
}
