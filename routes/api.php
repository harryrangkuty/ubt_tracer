<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
| API eksternal (token SSO SI-DARA lewat header Authorization: Bearer).
*/

Route::middleware(['api.sso'])->group(function () {
    Route::get('/me', fn (Request $request) => $request->user());
});
