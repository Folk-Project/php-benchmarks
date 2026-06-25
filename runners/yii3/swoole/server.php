<?php

declare(strict_types=1);

use Nyholm\Psr7\Factory\Psr17Factory;
use Swoole\Http\Request as SwooleRequest;
use Swoole\Http\Response as SwooleResponse;
use Swoole\Http\Server;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Yii\Http\Application;

require_once __DIR__ . '/vendor/autoload.php';

$workers = (int)(getenv('WORKERS') ?: 4);

$http = new Server('0.0.0.0', 8080, SWOOLE_PROCESS);
$http->set([
    'worker_num' => $workers,
    'log_level'  => SWOOLE_LOG_WARNING,
    'hook_flags' => SWOOLE_HOOK_ALL,
]);

/** @var Application|null $app */
$app = null;
/** @var Psr17Factory|null $psr17 */
$psr17 = null;
/** @var Closure|null $resetCurrentRoute */
$resetCurrentRoute = null;

$http->on('workerStart', function () use (&$app, &$psr17, &$resetCurrentRoute): void {
    $container    = require __DIR__ . '/src/bootstrap.php';
    $app          = $container->get(Application::class);
    $psr17        = new Psr17Factory();
    $currentRoute = $container->get(CurrentRoute::class);
    // CurrentRoute is stateful — reset between requests
    $resetCurrentRoute = Closure::bind(
        function (): void { $this->uri = null; $this->route = null; $this->arguments = []; },
        $currentRoute,
        CurrentRoute::class,
    );
});

$http->on('request', function (SwooleRequest $swooleReq, SwooleResponse $swooleRes) use (
    &$app, &$psr17, &$resetCurrentRoute
): void {
    $factory = $psr17;
    $resetCurrentRoute();

    $serverVars = array_change_key_case($swooleReq->server ?? [], CASE_UPPER);
    $uri        = ($serverVars['REQUEST_URI'] ?? '/');
    if (!empty($serverVars['QUERY_STRING'])) {
        $uri .= '?' . $serverVars['QUERY_STRING'];
    }
    $host    = $swooleReq->header['host'] ?? 'localhost';
    $method  = $serverVars['REQUEST_METHOD'] ?? 'GET';
    $uriObj  = $factory->createUri('http://' . $host . $uri);
    $request = $factory->createServerRequest($method, $uriObj, $serverVars);
    foreach ($swooleReq->header ?? [] as $name => $value) {
        $request = $request->withAddedHeader($name, $value);
    }
    $raw = $swooleReq->rawContent();
    if ($raw !== '' && $raw !== false) {
        $request = $request->withBody($factory->createStream($raw));
    }

    $response = $app->handle($request);

    $swooleRes->status($response->getStatusCode());
    foreach ($response->getHeaders() as $name => $values) {
        foreach ($values as $value) {
            $swooleRes->header($name, $value);
        }
    }
    $body = $response->getBody();
    if ($body->isSeekable()) {
        $body->rewind();
    }
    $swooleRes->end($body->getContents());
});

$http->start();
