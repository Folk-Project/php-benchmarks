<?php

declare(strict_types=1);

namespace App\Handler;

use Nyholm\Psr7\Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class CpuHandler implements RequestHandlerInterface
{
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $n = 1000;
        $result = 0;
        for ($i = 0; $i < $n; $i++) {
            $result += $i * $i;
        }
        $response = new Response(200, ['Content-Type' => 'application/json']);
        $response->getBody()->write((string) json_encode(['result' => $result]));
        return $response;
    }
}
