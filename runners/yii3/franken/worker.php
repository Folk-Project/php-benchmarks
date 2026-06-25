<?php

declare(strict_types=1);

use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7Server\ServerRequestCreator;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Yii\Http\Application;

// When deployed as public/index.php, project root is one level up.
$projectRoot = is_file(__DIR__ . '/vendor/autoload.php') ? __DIR__ : dirname(__DIR__);
require_once $projectRoot . '/vendor/autoload.php';

$container    = require $projectRoot . '/src/bootstrap.php';
$app          = $container->get(Application::class);
$currentRoute = $container->get(CurrentRoute::class);

// CurrentRoute is a stateful singleton — reset it before each request in worker mode.
$resetCurrentRoute = Closure::bind(
    function (): void { $this->uri = null; $this->route = null; $this->arguments = []; },
    $currentRoute,
    CurrentRoute::class,
);

$factory = new Psr17Factory();
$creator = new ServerRequestCreator($factory, $factory, $factory, $factory);

ignore_user_abort(true);

while (frankenphp_handle_request(function () use ($app, $creator, $resetCurrentRoute): void {
    $resetCurrentRoute();
    $request  = $creator->fromGlobals();
    $response = $app->handle($request);

    http_response_code($response->getStatusCode());
    foreach ($response->getHeaders() as $name => $values) {
        foreach ($values as $value) {
            header("$name: $value", false);
        }
    }
    $body = $response->getBody();
    if ($body->isSeekable()) {
        $body->rewind();
    }
    echo $body->getContents();
})) {
    gc_collect_cycles();
}
