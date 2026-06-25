<?php

declare(strict_types=1);

error_reporting(E_ALL ^ E_DEPRECATED);
require_once __DIR__ . '/vendor/autoload.php';

use App\Application\Exception\Handler;
use Spiral\Boot\Bootloader\Bootloader;
use Spiral\Boot\Bootloader\CoreBootloader;
use Spiral\Bootloader as Framework;
use Spiral\Bootloader\Http\HttpBootloader;
use Spiral\Bootloader\I18nBootloader;
use Spiral\Core\Container;
use Spiral\Core\Options;
use Spiral\DotEnv\Bootloader\DotenvBootloader;
use Spiral\Framework\Kernel;
use Spiral\Http\ErrorHandler\PlainRenderer;
use Spiral\Http\ErrorHandler\RendererInterface;
use Spiral\Http\Middleware\ErrorHandlerMiddleware\EnvSuppressErrors;
use Spiral\Http\Middleware\ErrorHandlerMiddleware\SuppressErrorsInterface;
use Spiral\Monolog\Bootloader\MonologBootloader;
use Spiral\Nyholm\Bootloader\NyholmBootloader;
use Spiral\Tokenizer\Bootloader\TokenizerListenerBootloader;
use App\Application\Bootloader as AppBootloader;

final class WarmupRendererBootloader extends Bootloader
{
    protected const BINDINGS = [
        RendererInterface::class       => PlainRenderer::class,
        SuppressErrorsInterface::class => EnvSuppressErrors::class,
    ];
}

final class WarmupKernel extends Kernel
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

            WarmupRendererBootloader::class,
        ];
    }

    public function defineAppBootloaders(): array
    {
        return [AppBootloader\AppBootloader::class];
    }
}

$options = new Options();
$options->allowSingletonsRebinding = true;
$options->validateArguments = false;
$coreContainer = new Container(options: $options);
$kernel = WarmupKernel::create(
    directories: [
        'root'   => __DIR__,
        'locale' => __DIR__ . '/app/locale/',
    ],
    exceptionHandler: Handler::class,
    container: $coreContainer,
)->run();

if ($kernel === null) {
    fwrite(STDERR, "Warmup kernel boot failed\n");
    exit(1);
}
echo "Warmup OK\n";
