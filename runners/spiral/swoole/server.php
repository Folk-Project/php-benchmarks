<?php

declare(strict_types=1);

use App\Application\Exception\Handler;
use App\Application\Kernel;
use Spiral\Core\Container;
use Spiral\Core\Options;
use Spiral\Core\Scope;
use Spiral\Http\Http;
use Nyholm\Psr7\Factory\Psr17Factory;
use Swoole\Http\Request as SwooleRequest;
use Swoole\Http\Response as SwooleResponse;
use Swoole\Http\Server;

error_reporting(E_ALL ^ E_DEPRECATED);
ini_set('display_errors', 'stderr');
require_once __DIR__ . '/vendor/autoload.php';

$workers = (int) ($_SERVER['WORKERS'] ?? getenv('WORKERS') ?: 4);

$http  = new Server('0.0.0.0', 8080, SWOOLE_PROCESS);
$http->set([
    'worker_num' => $workers,
    'log_level'  => SWOOLE_LOG_WARNING,
]);

/** @var Container $container */
$container = null;
/** @var Http $spiralHttp */
$spiralHttp = null;

$http->on('workerStart', function () use (&$container, &$spiralHttp): void {
    $options = new Options();
    $options->allowSingletonsRebinding = false;
    $options->validateArguments        = false;

    $coreContainer = new Container(options: $options);
    $kernel        = Kernel::create(
        directories:      ['root' => __DIR__],
        exceptionHandler: Handler::class,
        container:        $coreContainer,
    )->run();

    // Access protected $container via reflection
    $ref       = new ReflectionProperty($kernel, 'container');
    $container = $ref->getValue($kernel);

    $spiralHttp = $container->get(Http::class);
});

$factory = new Psr17Factory();

$http->on('request', function (SwooleRequest $swooleReq, SwooleResponse $swooleRes) use (
    &$container, &$spiralHttp, $factory
): void {
    $uri = ($swooleReq->server['request_uri'] ?? '/');
    if (!empty($swooleReq->server['query_string'])) {
        $uri .= '?' . $swooleReq->server['query_string'];
    }

    $psrRequest = $factory->createServerRequest(
        $swooleReq->server['request_method'] ?? 'GET',
        $uri,
        $swooleReq->server ?? [],
    );

    foreach ($swooleReq->header ?? [] as $name => $value) {
        $psrRequest = $psrRequest->withHeader($name, $value);
    }

    if (!empty($swooleReq->rawContent())) {
        $body       = $factory->createStream($swooleReq->rawContent());
        $psrRequest = $psrRequest->withBody($body);
    }

    try {
        $psrResponse = $container->runScope(
            new Scope('http'),
            static function () use ($spiralHttp, $psrRequest) {
                return $spiralHttp->handle($psrRequest);
            },
        );

        $swooleRes->status($psrResponse->getStatusCode());
        foreach ($psrResponse->getHeaders() as $name => $values) {
            $swooleRes->header($name, implode(', ', $values));
        }
        $body = $psrResponse->getBody();
        if ($body->isSeekable()) {
            $body->rewind();
        }
        $swooleRes->end($body->getContents());
    } catch (\Throwable $e) {
        $swooleRes->status(500);
        $swooleRes->end('Internal Server Error');
    }
});

$http->start();
