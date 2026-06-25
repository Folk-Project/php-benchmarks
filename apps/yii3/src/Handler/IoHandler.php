<?php

declare(strict_types=1);

namespace App\Handler;

use Nyholm\Psr7\Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class IoHandler implements RequestHandlerInterface
{
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'bench_');
        file_put_contents($tmpFile, str_repeat('x', 4096));
        $data = (string) file_get_contents($tmpFile);
        unlink($tmpFile);
        $response = new Response(200, ['Content-Type' => 'application/json']);
        $response->getBody()->write((string) json_encode(['bytes' => strlen($data)]));
        return $response;
    }
}
