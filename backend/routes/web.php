<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'app' => "D' Todo Minimarket API",
        'status' => 'ok',
        'version' => '1.1',
    ], 200);
});
