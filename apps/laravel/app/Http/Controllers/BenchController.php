<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

class BenchController extends Controller
{
    public function ping(): JsonResponse
    {
        return response()->json(['status' => 'ok']);
    }

    public function cpu(): JsonResponse
    {
        $hash = password_hash('benchmark-payload', PASSWORD_BCRYPT, ['cost' => 4]);
        return response()->json(['hash' => $hash]);
    }

    public function io(): JsonResponse
    {
        usleep(10_000);
        return response()->json(['slept_ms' => 10]);
    }
}
