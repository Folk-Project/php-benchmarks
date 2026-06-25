<?php

declare(strict_types=1);

use Nyholm\Psr7\Factory\Psr17Factory;
use Spiral\RoadRunner\Http\PSR7Worker;
use Spiral\RoadRunner\Worker;
use Symfony\Bridge\PsrHttpMessage\Factory\HttpFoundationFactory;
use Symfony\Bridge\PsrHttpMessage\Factory\PsrHttpFactory;
use Symfony\Component\Dotenv\Dotenv;

require_once __DIR__ . '/vendor/autoload.php';

// RoadRunner workers don't go through Symfony Runtime — load .env manually.
if (class_exists(Dotenv::class) && is_file(__DIR__ . '/.env')) {
    (new Dotenv())->loadEnv(__DIR__ . '/.env');
}

$kernel = new App\Kernel($_ENV['APP_ENV'] ?? 'prod', false);
$kernel->boot();

$rrWorker   = Worker::create();
$psr17      = new Psr17Factory();
$psr7Worker = new PSR7Worker($rrWorker, $psr17, $psr17, $psr17);

$sfFactory  = new HttpFoundationFactory();
$psrFactory = new PsrHttpFactory($psr17, $psr17, $psr17, $psr17);

while (true) {
    $psrRequest = $psr7Worker->waitRequest();
    if ($psrRequest === null) {
        break;
    }

    try {
        $sfRequest  = $sfFactory->createRequest($psrRequest);
        $sfResponse = $kernel->handle($sfRequest);
        $psr7Worker->respond($psrFactory->createResponse($sfResponse));
        $kernel->terminate($sfRequest, $sfResponse);
    } catch (\Throwable $e) {
        $psr7Worker->getWorker()->error((string) $e);
    }
}
