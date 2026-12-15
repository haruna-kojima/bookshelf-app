<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FavoriteController extends Controller
{
    /**
     * 1ページあたりの表示件数
     */
    private const PER_PAGE = 10;

    /**
     * ログイン中のユーザーのお気に入り一覧（お気に入りに追加した新しい順）
     */
    public function index(Request $request): View
    {
        $books = $request->user()->favoriteBooks()->latestFavoritedFirst()->paginate(self::PER_PAGE);

        return view('favorites.index', compact('books'));
    }

    /**
     * お気に入りを付け外しする
     *
     * 書籍詳細・お気に入り一覧のどちらからも押せるため、押した画面に戻る。
     */
    public function toggle(Request $request, Book $book): RedirectResponse
    {
        $request->user()->toggleFavorite($book);

        return back();
    }
}
