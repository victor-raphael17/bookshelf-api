<?php

use App\Http\Controllers\Api\BookController;
use App\Http\Controllers\Api\GenreController;
use Illuminate\Support\Facades\Route;

Route::apiResource('genres', GenreController::class)
    ->where(['genre' => '[0-9]{1,18}']);

Route::apiResource('books', BookController::class)
    ->where(['book' => '[0-9]{1,18}']);
