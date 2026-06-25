<?php

declare(strict_types=1);

use App\Application\Exception\Handler;
use Spiral\Boot\Bootloader\Bootloader;
use Spiral\Boot\Bootloader\CoreBootloader;
use Spiral\Bootloader as Framework;
use Spiral\Bootloader\Http\HttpBootloader;
use Spiral\Bootloader\I18nBootloader;
use Spiral\Core\Container;
use Spiral\Core\Options;
use Spiral\Core\Scope;
use Spiral\DotEnv\Bootloader\DotenvBootloader;
use Spiral\Framework\Kernel;
use Spiral\Http\ErrorHandler\PlainRenderer;
use Spiral\Http\ErrorHandler\RendererInterface;
use Spiral\Http\Http;
use Spiral\Http\Middleware\ErrorHandlerMiddleware\EnvSuppressErrors;
use Spiral\Http\Middleware\ErrorHandlerMiddleware\SuppressErrorsInterface;
use Spiral\Monolog\Bootloader\MonologBootloader;
use Spiral\Nyholm\Bootloader\NyholmBootloader;
use Spiral\Tokenizer\Bootloader\TokenizerListenerBootloader;
use App\Application\Bootloader as AppBootloader;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7Server\ServerRequestCreator;

error_reporting(E_ALL ^ E_DEPRECATED);
ini_set('display_errors', 'stderr');

// When deployed as public/index.php, project root is one level up
$projectRoot = is_file(__DIR__ . '/vendor/autoload.php') ? __DIR__ : dirname(__DIR__);
require_once $projectRoot . '/vendor/autoload.php';

// Override ViewRenderer → PlainRenderer (ViewRenderer requires ViewsInterface which needs ViewsBootloader)
final class FrankenPhpRendererBootloader extends Bootloader
{
    protected const BINDINGS = [
        RendererInterface::class       => PlainRenderer::class,
        SuppressErrorsInterface::class => EnvSuppressErrors::class,
    ];
}

// Slim kernel: HTTP + routing + i18n, no RoadRunner (no sockets dependency)
final class FrankenKernel extends Kernel
{
    public function defineSystemBootloaders(): array
    {
        return [
            CoreBootloader::class,
            DotenvBootloader::class,
            TokenizerListenerBootloader::class,
        ];
    }

    public function defineBootloaders(): array
    {
        return [
            MonologBootloader::class,
            AppBootloader\ExceptionHandlerBootloader::class,
            AppBootloader\LoggingBootloader::class,

            Framework\SnapshotsBootloader::class,
            Framework\Security\EncrypterBootloader::class,

            HttpBootloader::class,
            Framework\Http\RouterBootloader::class,
            Framework\Http\JsonPayloadsBootloader::class,
            Framework\Http\CookiesBootloader::class,
            Framework\Http\SessionBootloader::class,

            NyholmBootloader::class,
            Framework\Http\CsrfBootloader::class,
            I18nBootloader::class,

            Framework\CommandBootloader::class,
            AppBootloader\RoutesBootloader::class,

            // Must be last: overrides ExceptionHandlerBootloader's ViewRenderer binding
            FrankenPhpRendererBootloader::class,
        ];
    }

    public function defineAppBootloaders(): array
    {
        return [];
    }
}

$options = new Options();
$options->allowSingletonsRebinding = true;
$options->validateArguments        = false;

$coreContainer = new Container(options: $options);
$kernel        = FrankenKernel::create(
    directories:      [
        'root'   => $projectRoot,
        'locale' => $projectRoot . '/app/locale/',
    ],
    exceptionHandler: Handler::class,
    container:        $coreContainer,
)->run();

if ($kernel === null) {
    fwrite(fopen('php://stderr', 'w'), "Spiral kernel boot failed\n");
    exit(1);
}

$ref       = new ReflectionProperty($kernel, 'container');
$container = $ref->getValue($kernel);

$factory    = new Psr17Factory();
$creator    = new ServerRequestCreator($factory, $factory, $factory, $factory);
$spiralHttp = $container->get(Http::class);

ignore_user_abort(true);

while (frankenphp_handle_request(function () use ($container, $creator, $spiralHttp): void {
    $psrRequest  = $creator->fromGlobals();
    $psrResponse = $container->runScope(
        new Scope('http'),
        static function () use ($spiralHttp, $psrRequest): \Psr\Http\Message\ResponseInterface {
            return $spiralHttp->handle($psrRequest);
        },
    );

    http_response_code($psrResponse->getStatusCode());
    foreach ($psrResponse->getHeaders() as $name => $values) {
        foreach ($values as $value) {
            header("$name: $value", false);
        }
    }
    $body = $psrResponse->getBody();
    if ($body->isSeekable()) {
        $body->rewind();
    }
    echo $body->getContents();
})) {
    gc_collect_cycles();
}
