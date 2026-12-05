<?php

use App\Http\Controllers\BookController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\GenreController;
use App\Http\Controllers\RankingController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\ReviewLikeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| ログイン・会員登録・ログアウトのルートは Fortify が定義する。
| /books/create などの固定パスは /books/{book} より先に定義する必要があるため、
| 認証が必要なルートを先に、公開ルートを後に定義している。
|
*/

// 認証が必要なルート
Route::middleware('auth')->group(function () {
    // 書籍（登録・編集・削除）
    Route::resource('books', BookController::class)->except(['index', 'show']);

    // お気に入り
    Route::get('/favorites', [FavoriteController::class, 'index'])->name('favorites.index');
    Route::post('/books/{book}/favorites', [FavoriteController::class, 'toggle'])->name('favorites.toggle');

    // レビュー
    Route::post('/books/{book}/reviews', [ReviewController::class, 'store'])->name('reviews.store');
    Route::resource('reviews', ReviewController::class)->only(['edit', 'update', 'destroy']);

    // レビューへのいいね
    Route::post('/reviews/{review}/like', [ReviewLikeController::class, 'toggle'])->name('reviews.like');

    // ジャンル
    Route::resource('genres', GenreController::class);
});

// 公開ルート
Route::get('/', [BookController::class, 'index']);
Route::resource('books', BookController::class)->only(['index', 'show']);
Route::get('/ranking', [RankingController::class, 'index'])->name('ranking.index');
