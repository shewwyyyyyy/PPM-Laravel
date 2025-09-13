<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Users;

Route::prefix('users')->group(function() {
    Route::post('login', [Users::class, 'loginByIdentifier']);
});
