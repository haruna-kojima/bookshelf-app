<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\View\View;

class RankingController extends Controller
{
    /**
     * ランキングに表示する件数
     */
    private const LIMIT = 10;

    /**
     * 平均評価ランキング TOP10（公開）
     */
    public function index(): View
    {
        $rankedBooks = Book::rankedByAverageRating()->limit(self::LIMIT)->get();

        return view('ranking.index', compact('rankedBooks'));
    }
}
