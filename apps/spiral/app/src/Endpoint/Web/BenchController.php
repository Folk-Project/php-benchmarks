<?php

declare(strict_types=1);

namespace App\Endpoint\Web;

use Psr\Http\Message\ResponseInterface;
use Spiral\Http\ResponseWrapper;
use Spiral\Router\Annotation\Route;

final class BenchController
{
    public function __construct(private readonly ResponseWrapper $response) {}

    #[Route(route: '/ping', name: 'bench.ping', methods: 'GET')]
    public function ping(): ResponseInterface
    {
        return $this->response->json(['status' => 'ok']);
    }

    #[Route(route: '/bench/cpu', name: 'bench.cpu', methods: 'GET')]
    public function cpu(): ResponseInterface
    {
        $hash = password_hash('benchmark-payload', PASSWORD_BCRYPT, ['cost' => 4]);
        return $this->response->json(['hash' => $hash]);
    }

    #[Route(route: '/bench/io', name: 'bench.io', methods: 'GET')]
    public function io(): ResponseInterface
    {
        usleep(10_000);
        return $this->response->json(['slept_ms' => 10]);
    }
}
