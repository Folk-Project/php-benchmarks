<?php

declare(strict_types=1);

use Swoole\HTTP\Server;
use Swoole\HTTP\Request as SwooleRequest;
use Swoole\HTTP\Response as SwooleResponse;
use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\HttpFoundation\Request;

require_once __DIR__ . '/vendor/autoload.php';

// Swoole doesn't go through Symfony Runtime, so we load .env manually.
if (class_exists(Dotenv::class) && is_file(__DIR__ . '/.env')) {
    (new Dotenv())->loadEnv(__DIR__ . '/.env');
}

$workers = (int)(getenv('WORKERS') ?: 4);

$http = new Server('0.0.0.0', 8080, SWOOLE_PROCESS);
$http->set([
    'worker_num'  => $workers,
    'log_level'   => SWOOLE_LOG_WARNING,
    // Converts blocking calls (usleep, file IO, etc.) to coroutine-aware equivalents.
    // This is what makes Swoole non-blocking on the IO benchmark.
    'hook_flags'  => SWOOLE_HOOK_ALL,
]);

// Each worker process gets its own kernel — no shared state between workers.
$http->on('workerStart', function (Server $server, int $workerId): void {
    global $kernel;
    $kernel = new App\Kernel('prod', false);
    $kernel->boot();
});

$http->on('request', function (SwooleRequest $swooleReq, SwooleResponse $swooleRes): void {
    global $kernel;

    // Swoole provides lowercase server keys; Symfony expects uppercase.
    $server = array_change_key_case($swooleReq->server ?? [], CASE_UPPER);
    $server['SERVER_NAME'] = $swooleReq->header['host'] ?? 'localhost';

    $sfRequest = Request::create(
        uri: $server['REQUEST_URI'] ?? '/',
        method: $server['REQUEST_METHOD'] ?? 'GET',
        parameters: array_merge($swooleReq->get ?? [], $swooleReq->post ?? []),
        cookies: $swooleReq->cookie ?? [],
        files: [],
        server: $server,
        content: $swooleReq->rawContent() ?: null,
    );
    foreach ($swooleReq->header ?? [] as $name => $value) {
        $sfRequest->headers->set($name, $value);
    }

    $sfResponse = $kernel->handle($sfRequest);

    $swooleRes->status($sfResponse->getStatusCode());
    foreach ($sfResponse->headers->all() as $name => $values) {
        foreach ($values as $value) {
            $swooleRes->header($name, $value);
        }
    }
    $swooleRes->end($sfResponse->getContent());

    $kernel->terminate($sfRequest, $sfResponse);
});

$http->start();
