<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreGenreRequest;
use App\Http\Requests\UpdateGenreRequest;
use App\Models\Genre;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * ジャンル管理
 *
 * ジャンルは所有者を持たない共有データのため、ログインしていれば誰でも操作できる（Policy なし）。
 */
class GenreController extends Controller
{
    /**
     * ジャンル詳細の書籍の1ページあたりの表示件数
     */
    private const BOOKS_PER_PAGE = 10;

    /**
     * ジャンル一覧（書籍数つき、ID の小さい順）
     */
    public function index(): View
    {
        $genres = Genre::withCount('books')->orderBy('id')->get();

        return view('genres.index', compact('genres'));
    }

    /**
     * ジャンル作成画面
     */
    public function create(): View
    {
        return view('genres.create');
    }

    /**
     * ジャンルを作成する
     */
    public function store(StoreGenreRequest $request): RedirectResponse
    {
        Genre::create($request->validated());

        return redirect()->route('genres.index')->with('success', 'ジャンルを作成しました');
    }

    /**
     * ジャンル詳細（ジャンルに属する書籍を登録の新しい順で表示）
     */
    public function show(Genre $genre): View
    {
        $books = $genre->books()->with('genres')->latestFirst()->paginate(self::BOOKS_PER_PAGE);

        return view('genres.show', compact('genre', 'books'));
    }

    /**
     * ジャンル編集画面
     */
    public function edit(Genre $genre): View
    {
        return view('genres.edit', compact('genre'));
    }

    /**
     * ジャンルを更新する
     */
    public function update(UpdateGenreRequest $request, Genre $genre): RedirectResponse
    {
        $genre->update($request->validated());

        return redirect()->route('genres.index')->with('success', 'ジャンルを更新しました');
    }

    /**
     * ジャンルを削除する（書籍が紐付いている場合は削除しない）
     */
    public function destroy(Genre $genre): RedirectResponse
    {
        if (! $genre->deleteIfNoBooks()) {
            return redirect()->route('genres.index')
                ->with('error', 'このジャンルには書籍が登録されているため削除できません');
        }

        return redirect()->route('genres.index')->with('success', 'ジャンルを削除しました');
    }
}
