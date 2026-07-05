<?php

declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';

if (!function_exists('folk_version')) {
    fwrite(STDERR, "Error: folk extension is not loaded.\n");
    exit(1);
}

$container = require __DIR__ . '/src/bootstrap.php';

\Folk\Yii3\FolkBootstrap::register($container);

$loop = new \Folk\Sdk\Worker\WorkerLoop();
if (isset($GLOBALS['folk_worker_boot_hook'])) {
    ($GLOBALS['folk_worker_boot_hook'])($loop);
}

// CurrentRoute is stateful — register a resetter for worker-mode reuse
$currentRoute = $container->get(\Yiisoft\Router\CurrentRoute::class);
$loop->registerResetter(new class ($currentRoute) implements \Folk\Sdk\Reset\ResettableInterface {
    public function __construct(private readonly \Yiisoft\Router\CurrentRoute $cr) {}

    public function reset(): void
    {
        \Closure::bind(
            function (): void { $this->uri = null; $this->route = null; $this->arguments = []; },
            $this->cr,
            \Yiisoft\Router\CurrentRoute::class,
        )();
    }
});

// Fork-after-warm (NTS): install the dispatch fn, then fork workers + supervise.
$server = new \Folk\Server($argv[1] ?? 'folk.toml');
$server->serveForked($loop->prepareDispatch());
