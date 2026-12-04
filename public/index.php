<?php

$host = strtolower($_SERVER['HTTP_HOST'] ?? '');
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

if (str_contains($host, 'project.gulabedmediatek.com') && ! str_starts_with($path, '/api')) {
    http_response_code(200);
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store');
    echo <<<'HTML'
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>PAGE MOVE</title>
<style>
html, body { margin: 0; height: 100%; background: #111; color: #fff; font-family: system-ui, sans-serif; }
main { min-height: 100%; display: flex; align-items: center; justify-content: center; text-align: center; padding: 24px; }
h1 { margin: 0 0 16px; font-size: clamp(40px, 8vw, 72px); letter-spacing: 0.08em; font-weight: 700; }
p { margin: 0; font-size: 18px; }
a { color: #fff; }
</style>
</head>
<body>
<main>
<div>
<h1>PAGE MOVE</h1>
<p>Aplikasi pindah ke <a href="https://internalgmt.my.id">https://internalgmt.my.id</a></p>
</div>
</main>
</body>
</html>
HTML;
    exit;
}

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
