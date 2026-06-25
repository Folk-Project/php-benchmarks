<?php

declare(strict_types=1);

use Spiral\RoadRunner\Http\PSR7Worker;
use Spiral\RoadRunner\Worker;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\ServerRequest;

ini_set('display_errors', 'stderr');
require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

$worker  = Worker::create();
$factory = new Psr17Factory();
$psr7    = new PSR7Worker($worker, $factory, $factory, $factory);

while (true) {
    try {
        $psrRequest = $psr7->waitRequest();
        if ($psrRequest === null) {
            break;
        }
    } catch (\Throwable $e) {
        $psr7->respond(new \Nyholm\Psr7\Response(400));
        continue;
    }

    try {
        // Convert PSR-7 to Laravel/Symfony HTTP Foundation request
        $bridge = new \Symfony\Bridge\PsrHttpMessage\Factory\HttpFoundationFactory();
        $sfRequest = $bridge->createRequest($psrRequest);
        $laravelRequest = \Illuminate\Http\Request::createFromBase($sfRequest);

        $laravelResponse = $kernel->handle($laravelRequest);

        // Convert back to PSR-7
        $psrFactory = new \Symfony\Bridge\PsrHttpMessage\Factory\PsrHttpFactory($factory, $factory, $factory, $factory);
        $psrResponse = $psrFactory->createResponse($laravelResponse);

        $psr7->respond($psrResponse);

        $kernel->terminate($laravelRequest, $laravelResponse);
    } catch (\Throwable $e) {
        $psr7->getWorker()->error((string) $e);
    }
}
