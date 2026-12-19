<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\IndexBookRequest;
use App\Http\Requests\Api\V1\StoreBookRequest;
use App\Http\Requests\UpdateBookRequest;
use App\Http\Resources\BookResource;
use App\Models\Book;
use App\Models\User;
use App\Services\BookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * 書籍の公開API（認証なし）
 *
 * 基本機能では誰でも更新・削除できる。応用機能で Sanctum を導入する際に BookPolicy を適用する。
 */
class BookController extends Controller
{
    /**
     * per_page を指定しなかった場合の1ページあたりの件数
     */
    private const DEFAULT_PER_PAGE = 10;

    public function __construct(private readonly BookService $bookService) {}

    /**
     * 書籍一覧（キーワード・ジャンルで検索、登録の新しい順）
     */
    public function index(IndexBookRequest $request): AnonymousResourceCollection
    {
        $books = Book::withListDetails()
            ->withCount('reviews')
            ->searchByKeyword($request->validated('keyword'))
            ->inGenre($request->validated('genre_id'))
            ->latestFirst()
            ->paginate($request->integer('per_page', self::DEFAULT_PER_PAGE))
            ->withQueryString();

        return BookResource::collection($books);
    }

    /**
     * 書籍を登録する（登録者は user_id で指定する）
     */
    public function store(StoreBookRequest $request): JsonResponse
    {
        $registrant = User::findOrFail($request->validated('user_id'));
        $book = $this->bookService->create($registrant, $request->safe()->except('user_id'));

        return (new BookResource($book->loadListDetails()))
            ->response()
            ->setStatusCode(JsonResponse::HTTP_CREATED);
    }

    /**
     * 書籍詳細（レビュー一覧を含む）
     */
    public function show(Book $book): BookResource
    {
        return new BookResource($book->loadApiDetails());
    }

    /**
     * 書籍を更新する（登録者は変更しない）
     */
    public function update(UpdateBookRequest $request, Book $book): BookResource
    {
        $this->bookService->update($book, $request->validated());

        return new BookResource($book->loadListDetails());
    }

    /**
     * 書籍を削除する
     *
     * レビュー・いいね・お気に入り・ジャンル紐付けは、外部キーの cascadeOnDelete により一緒に削除される。
     */
    public function destroy(Book $book): JsonResponse
    {
        $book->delete();

        return response()->json(['message' => '書籍を削除しました']);
    }
}
