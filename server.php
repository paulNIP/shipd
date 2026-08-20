<?php

/**
 * Laravel - A PHP Framework For Web Artisans
 *
 * @package  Laravel
 * @author   Taylor Otwell <taylor@laravel.com>
 */

$uri = urldecode(
    parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)
);

// This install keeps the front controller at the project root rather than in
// public/, so the document root is __DIR__ and asset URLs carry a "public/"
// prefix (see static_asset() in app/Http/Helpers.php). "artisan serve" starts
// the built-in server with its own document root at public/, so static files
// are resolved and served here instead of being handed back to PHP.

// Keep dotfiles and config out of reach, mirroring the .htaccess <Files> rule.
if (preg_match('#(^|/)\.|\.(env|json|lock|md|config\.js)$#i', $uri)) {
    http_response_code(404);
    return true;
}

$path = realpath(__DIR__.$uri);

if ($uri !== '/' && $path !== false && is_file($path) && str_starts_with($path, __DIR__.DIRECTORY_SEPARATOR)
    && ! str_ends_with(strtolower($path), '.php')) {
    static $mimes = [
        'css' => 'text/css', 'js' => 'text/javascript', 'mjs' => 'text/javascript',
        'map' => 'application/json', 'html' => 'text/html', 'txt' => 'text/plain',
        'xml' => 'text/xml', 'pdf' => 'application/pdf', 'zip' => 'application/zip',
        'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
        'gif' => 'image/gif', 'svg' => 'image/svg+xml', 'ico' => 'image/x-icon',
        'webp' => 'image/webp', 'avif' => 'image/avif', 'mp4' => 'video/mp4',
        'webm' => 'video/webm', 'mp3' => 'audio/mpeg', 'woff' => 'font/woff',
        'woff2' => 'font/woff2', 'ttf' => 'font/ttf', 'otf' => 'font/otf',
        'eot' => 'application/vnd.ms-fontobject',
    ];

    $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

    header('Content-Type: '.($mimes[$extension] ?? 'application/octet-stream'));
    header('Content-Length: '.filesize($path));
    readfile($path);

    return true;
}

require_once __DIR__.'/index.php';
