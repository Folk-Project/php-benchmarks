<?php

declare(strict_types=1);

use App\Handler\CpuHandler;
use App\Handler\IoHandler;
use App\Handler\NotFoundHandler;
use App\Handler\PingHandler;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\UploadedFileFactoryInterface;
use Psr\Http\Message\UriFactoryInterface;
use Yiisoft\Di\Container;
use Yiisoft\Di\ContainerConfig;
use Yiisoft\Middleware\Dispatcher\MiddlewareDispatcher;
use Yiisoft\Middleware\Dispatcher\MiddlewareFactory;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Router\FastRoute\UrlMatcher;
use Yiisoft\Router\Middleware\Router as RouterMiddleware;
use Yiisoft\Router\Route;
use Yiisoft\Router\RouteCollection;
use Yiisoft\Router\RouteCollectionInterface;
use Yiisoft\Router\RouteCollector;
use Yiisoft\Router\UrlMatcherInterface;
use Yiisoft\Yii\Http\Application;

$psr17 = new Psr17Factory();

return new Container(ContainerConfig::create()->withDefinitions([
    ResponseFactoryInterface::class      => $psr17,
    ServerRequestFactoryInterface::class => $psr17,
    StreamFactoryInterface::class        => $psr17,
    UriFactoryInterface::class           => $psr17,
    UploadedFileFactoryInterface::class  => $psr17,

    RouteCollectionInterface::class => static function (): RouteCollection {
        $collector = new RouteCollector();
        $collector->addRoute(Route::get('/ping')->action(PingHandler::class)->name('ping'));
        $collector->addRoute(Route::get('/bench/cpu')->action(CpuHandler::class)->name('cpu'));
        $collector->addRoute(Route::get('/bench/io')->action(IoHandler::class)->name('io'));
        return new RouteCollection($collector);
    },

    UrlMatcherInterface::class => UrlMatcher::class,
    CurrentRoute::class        => CurrentRoute::class,

    MiddlewareFactory::class => static fn (ContainerInterface $c) => new MiddlewareFactory($c),

    Application::class => static function (ContainerInterface $c): Application {
        $dispatcher = (new MiddlewareDispatcher($c->get(MiddlewareFactory::class)))
            ->withMiddlewares([RouterMiddleware::class]);
        return new Application($dispatcher, null, $c->get(NotFoundHandler::class));
    },
]));
