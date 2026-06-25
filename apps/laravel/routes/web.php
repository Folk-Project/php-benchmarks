<?php

use App\Http\Controllers\BenchController;
use Illuminate\Support\Facades\Route;

Route::get('/ping', [BenchController::class, 'ping']);
Route::get('/bench/cpu', [BenchController::class, 'cpu']);
Route::get('/bench/io', [BenchController::class, 'io']);
