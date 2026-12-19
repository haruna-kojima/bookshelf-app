<?php

use App\Http\Controllers\Api\V1\BookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| 外部アプリケーション向けの公開API。RouteServiceProvider により /api が先頭に付く。
| 基本機能では認証なしで提供し、応用機能で Sanctum によるトークン認証を追加する。
|
*/

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::apiResource('books', BookController::class);
});
