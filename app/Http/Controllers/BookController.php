<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookRequest;
use App\Http\Requests\UpdateBookRequest;
use App\Models\Book;
use App\Models\Genre;
use App\Services\BookService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BookController extends Controller
{
    /**
     * 1ページあたりの表示件数
     */
    private const PER_PAGE = 10;

    public function __construct(private readonly BookService $bookService) {}

    /**
     * 書籍一覧（公開）
     */
    public function index(): View
    {
        $books = Book::withListDetails()->latestFirst()->paginate(self::PER_PAGE);

        return view('books.index', compact('books'));
    }

    /**
     * 書籍詳細（公開）
     */
    public function show(Book $book): View
    {
        $book->loadDetails();

        return view('books.show', compact('book'));
    }

    /**
     * 書籍登録画面
     */
    public function create(): View
    {
        $genres = Genre::orderBy('id')->get();

        return view('books.create', compact('genres'));
    }

    /**
     * 書籍を登録する
     */
    public function store(StoreBookRequest $request): RedirectResponse
    {
        $book = $this->bookService->create($request->user(), $request->validated());

        return redirect()->route('books.show', $book)->with('success', '書籍を登録しました');
    }

    /**
     * 書籍編集画面（登録した本人のみ）
     */
    public function edit(Book $book): View
    {
        $this->authorize('update', $book);

        $book->load('genres');
        $genres = Genre::orderBy('id')->get();

        return view('books.edit', compact('book', 'genres'));
    }

    /**
     * 書籍を更新する（登録した本人のみ）
     */
    public function update(UpdateBookRequest $request, Book $book): RedirectResponse
    {
        $this->authorize('update', $book);

        $this->bookService->update($book, $request->validated());

        return redirect()->route('books.show', $book)->with('success', '書籍情報を更新しました');
    }

    /**
     * 書籍を削除する（登録した本人のみ）
     *
     * レビュー・いいね・お気に入り・ジャンル紐付けは、外部キーの cascadeOnDelete により一緒に削除される。
     */
    public function destroy(Book $book): RedirectResponse
    {
        $this->authorize('delete', $book);

        $book->delete();

        return redirect()->route('books.index')->with('success', '書籍を削除しました');
    }
}
