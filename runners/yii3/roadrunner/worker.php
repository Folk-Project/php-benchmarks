<?php

declare(strict_types=1);

use Nyholm\Psr7\Factory\Psr17Factory;
use Spiral\RoadRunner\Http\PSR7Worker;
use Spiral\RoadRunner\Worker;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Yii\Http\Application;

require_once __DIR__ . '/vendor/autoload.php';

$container    = require __DIR__ . '/src/bootstrap.php';
$app          = $container->get(Application::class);
$currentRoute = $container->get(CurrentRoute::class);

// CurrentRoute is stateful — reset between requests
$resetCurrentRoute = Closure::bind(
    function (): void { $this->uri = null; $this->route = null; $this->arguments = []; },
    $currentRoute,
    CurrentRoute::class,
);

$worker = Worker::create();
$psr17  = new Psr17Factory();
$psr7   = new PSR7Worker($worker, $psr17, $psr17, $psr17);

while (true) {
    $request = $psr7->waitRequest();
    if ($request === null) {
        break;
    }

    try {
        $resetCurrentRoute();
        $response = $app->handle($request);
        $psr7->respond($response);
    } catch (\Throwable $e) {
        $psr7->getWorker()->error((string) $e);
    }
}
