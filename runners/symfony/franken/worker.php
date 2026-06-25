<?php

declare(strict_types=1);

use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\HttpFoundation\Request;

require_once __DIR__ . '/vendor/autoload.php';

// FrankenPHP worker mode doesn't go through Symfony Runtime — load .env manually.
if (class_exists(Dotenv::class) && is_file(__DIR__ . '/.env')) {
    (new Dotenv())->loadEnv(__DIR__ . '/.env');
}

$kernel = new App\Kernel($_ENV['APP_ENV'] ?? 'prod', false);
$kernel->boot();

// Keep running until FrankenPHP shuts down the worker.
while (frankenphp_handle_request(function () use ($kernel): void {
    $request = Request::createFromGlobals();
    $response = $kernel->handle($request);
    $response->send();
    $kernel->terminate($request, $response);
})) {
    gc_collect_cycles();
}
