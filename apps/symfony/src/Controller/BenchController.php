<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class BenchController
{
    #[Route('/ping', name: 'bench_ping', methods: ['GET'])]
    public function ping(): JsonResponse
    {
        return new JsonResponse(['status' => 'ok']);
    }

    // CPU-bound: bcrypt at low cost — taxes worker compute, not I/O
    #[Route('/bench/cpu', name: 'bench_cpu', methods: ['GET'])]
    public function cpu(): JsonResponse
    {
        $hash = password_hash('benchmark-payload', PASSWORD_BCRYPT, ['cost' => 4]);

        return new JsonResponse(['hash' => $hash]);
    }

    // IO-bound: fixed sleep — exposes concurrency model differences between runners
    #[Route('/bench/io', name: 'bench_io', methods: ['GET'])]
    public function io(): JsonResponse
    {
        usleep(10_000); // 10 ms

        return new JsonResponse(['slept_ms' => 10]);
    }
}
