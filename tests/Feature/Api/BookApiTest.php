<?php

namespace Tests\Feature\Api;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use App\Services\BookService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class BookApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Genre $genre;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->genre = Genre::factory()->create();
    }

    /**
     * 書籍登録API の正しい入力値
     *
     * @return array<string, mixed>
     */
    private function validInput(array $override = []): array
    {
        return array_merge([
            'user_id' => $this->user->id,
            'title' => 'テストの本',
            'author' => 'テスト著者',
            'isbn' => '9784000000001',
            'published_date' => '2020-01-01',
            'description' => 'テストの説明',
            'image_url' => 'https://example.com/image.jpg',
            'genres' => [$this->genre->id],
        ], $override);
    }

    // ---------- 一覧 ----------

    public function test_一覧はジャンル・平均評価・レビュー件数つきで返りレビューは含まない(): void
    {
        $book = Book::factory()->hasAttached($this->genre)->create();
        Review::factory()->for($book)->create(['rating' => 4]);
        Review::factory()->for($book)->create(['rating' => 5]);

        $this->getJson('/api/v1/books')
            ->assertOk()
            ->assertJsonPath('data.0.id', $book->id)
            ->assertJsonPath('data.0.genres', [['id' => $this->genre->id, 'name' => $this->genre->name]])
            ->assertJsonPath('data.0.average_rating', 4.5)
            ->assertJsonPath('data.0.reviews_count', 2)
            ->assertJsonMissingPath('data.0.reviews')
            ->assertJsonStructure([
                'data' => [[
                    'id', 'title', 'author', 'isbn', 'published_date', 'description', 'image_url',
                    'user_id', 'genres', 'average_rating', 'reviews_count', 'created_at', 'updated_at',
                ]],
                'links',
                'meta' => ['current_page', 'per_page', 'total'],
            ]);
    }

    public function test_レビューがない書籍は平均評価がnullでレビュー件数が0(): void
    {
        Book::factory()->create();

        $this->getJson('/api/v1/books')
            ->assertOk()
            ->assertJsonPath('data.0.average_rating', null)
            ->assertJsonPath('data.0.reviews_count', 0);
    }

    public function test_平均評価は小数第一位に丸める(): void
    {
        $book = Book::factory()->create();
        Review::factory()->for($book)->create(['rating' => 4]);
        Review::factory()->for($book)->create(['rating' => 4]);
        Review::factory()->for($book)->create(['rating' => 5]);

        $this->getJson('/api/v1/books')->assertJsonPath('data.0.average_rating', 4.3);
    }

    public function test_一覧は登録の新しい順で同じ日時なら_i_dの大きい順(): void
    {
        $oldest = Book::factory()->create(['created_at' => Carbon::parse('2026-01-01 00:00:00')]);
        $sameTimeFirst = Book::factory()->create(['created_at' => Carbon::parse('2026-02-01 00:00:00')]);
        $sameTimeSecond = Book::factory()->create(['created_at' => Carbon::parse('2026-02-01 00:00:00')]);

        $response = $this->getJson('/api/v1/books')->assertOk();

        $this->assertSame(
            [$sameTimeSecond->id, $sameTimeFirst->id, $oldest->id],
            array_column($response->json('data'), 'id'),
        );
    }

    public function test_per_pageを指定しなければ10件ずつ返す(): void
    {
        Book::factory()->count(11)->create();

        $this->getJson('/api/v1/books')
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('meta.total', 11);
    }

    public function test_per_pageとpageを指定できる(): void
    {
        Book::factory()->count(5)->create();

        $this->getJson('/api/v1/books?per_page=2&page=3')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.current_page', 3);
    }

    public function test_ページのリンクに検索条件が引き継がれる(): void
    {
        Book::factory()->count(3)->create(['title' => '検索対象']);

        $nextUrl = $this->getJson('/api/v1/books?keyword=検索&per_page=1')->json('links.next');

        $this->assertStringContainsString('per_page=1', $nextUrl);
        $this->assertStringContainsString('keyword=', $nextUrl);
    }

    public function test_keywordでタイトルと著者を部分一致検索できる(): void
    {
        $titleMatch = Book::factory()->create(['title' => 'はじめてのLaravel', 'author' => '山田']);
        $authorMatch = Book::factory()->create(['title' => 'PHP入門', 'author' => 'Laravel太郎']);
        Book::factory()->create(['title' => 'Ruby入門', 'author' => '鈴木']);

        $ids = array_column($this->getJson('/api/v1/books?keyword=Laravel')->json('data'), 'id');

        $this->assertEqualsCanonicalizing([$titleMatch->id, $authorMatch->id], $ids);
    }

    public function test_keywordの記号は_lik_eの特殊文字として扱わない(): void
    {
        $percentBook = Book::factory()->create(['title' => '100%の力', 'author' => '山田']);
        Book::factory()->create(['title' => '1000の力', 'author' => '鈴木']);

        $ids = array_column($this->getJson('/api/v1/books?keyword='.urlencode('100%'))->json('data'), 'id');

        $this->assertSame([$percentBook->id], $ids);
    }

    public function test_genre_idでジャンルを絞り込める(): void
    {
        $otherGenre = Genre::factory()->create();
        $inGenre = Book::factory()->hasAttached($this->genre)->create();
        Book::factory()->hasAttached($otherGenre)->create();

        $ids = array_column($this->getJson("/api/v1/books?genre_id={$this->genre->id}")->json('data'), 'id');

        $this->assertSame([$inGenre->id], $ids);
    }

    public function test_keywordとgenre_idを組み合わせて検索できる(): void
    {
        $target = Book::factory()->hasAttached($this->genre)->create(['title' => 'Laravel実践']);
        Book::factory()->hasAttached($this->genre)->create(['title' => 'Ruby実践', 'author' => '鈴木']);
        Book::factory()->create(['title' => 'Laravel入門']);

        $ids = array_column(
            $this->getJson("/api/v1/books?keyword=Laravel&genre_id={$this->genre->id}")->json('data'),
            'id',
        );

        $this->assertSame([$target->id], $ids);
    }

    public function test_存在しないgenre_idはエラーにせず0件を返す(): void
    {
        Book::factory()->hasAttached($this->genre)->create();

        $this->getJson('/api/v1/books?genre_id=99999')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function invalidSearchProvider(): array
    {
        return [
            'per_page が0' => ['per_page=0', 'per_page', 'per_pageは1〜100の整数で指定してください'],
            'per_page が101' => ['per_page=101', 'per_page', 'per_pageは1〜100の整数で指定してください'],
            'per_page が数字以外' => ['per_page=abc', 'per_page', 'per_pageは1〜100の整数で指定してください'],
            'page が0' => ['page=0', 'page', 'pageは1以上の整数で指定してください'],
            'page が数字以外' => ['page=abc', 'page', 'pageは1以上の整数で指定してください'],
            'genre_id が数字以外' => ['genre_id=abc', 'genre_id', 'genre_idは整数で指定してください'],
            'keyword が256文字' => ['keyword='.str_repeat('あ', 256), 'keyword', 'keywordは255文字以内で入力してください'],
            'keyword が配列' => ['keyword[]=a', 'keyword', 'keywordは文字列で指定してください'],
        ];
    }

    #[DataProvider('invalidSearchProvider')]
    public function test_検索条件の形式が誤っていると422を返す(string $query, string $field, string $message): void
    {
        $this->getJson("/api/v1/books?{$query}")
            ->assertUnprocessable()
            ->assertJsonPath('message', '入力内容に誤りがあります')
            ->assertJsonPath("errors.{$field}.0", $message);
    }

    public function test_per_pageは100まで指定できる(): void
    {
        $this->getJson('/api/v1/books?per_page=100')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 100);
    }

    // ---------- 詳細 ----------

    public function test_詳細はレビューを新しい順に投稿者・いいね数・投稿日時つきで返す(): void
    {
        $book = Book::factory()->hasAttached($this->genre)->create();
        $reviewer = User::factory()->create(['name' => 'レビュー太郎']);
        $older = Review::factory()->for($book)->for($reviewer)->create([
            'rating' => 3,
            'created_at' => Carbon::parse('2026-01-01 10:00:00'),
        ]);
        $newer = Review::factory()->for($book)->create([
            'rating' => 5,
            'created_at' => Carbon::parse('2026-02-01 10:00:00'),
        ]);
        $older->likedByUsers()->attach(User::factory()->count(2)->create());

        $this->getJson("/api/v1/books/{$book->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $book->id)
            ->assertJsonPath('data.genres.0.name', $this->genre->name)
            ->assertJsonPath('data.average_rating', 4)
            ->assertJsonPath('data.reviews_count', 2)
            ->assertJsonPath('data.reviews.0.id', $newer->id)
            ->assertJsonPath('data.reviews.1.id', $older->id)
            ->assertJsonPath('data.reviews.1.user', ['id' => $reviewer->id, 'name' => 'レビュー太郎'])
            ->assertJsonPath('data.reviews.1.rating', 3)
            ->assertJsonPath('data.reviews.1.comment', $older->comment)
            ->assertJsonPath('data.reviews.1.likes_count', 2)
            ->assertJsonPath('data.reviews.1.created_at', $older->created_at->toJSON())
            ->assertJsonMissingPath('data.reviews.1.user.email');
    }

    public function test_存在しない書籍の詳細は404を返す(): void
    {
        $this->getJson('/api/v1/books/99999')
            ->assertNotFound()
            ->assertExactJson(['message' => '書籍が見つかりません']);
    }

    // ---------- 登録 ----------

    public function test_書籍を登録すると201で書籍を返しジャンルが紐付く(): void
    {
        $otherGenre = Genre::factory()->create();

        $response = $this->postJson('/api/v1/books', $this->validInput([
            'genres' => [$this->genre->id, $otherGenre->id],
        ]));

        $response->assertCreated()
            ->assertJsonPath('data.title', 'テストの本')
            ->assertJsonPath('data.user_id', $this->user->id)
            ->assertJsonPath('data.average_rating', null)
            ->assertJsonPath('data.reviews_count', 0)
            ->assertJsonCount(2, 'data.genres')
            ->assertJsonMissingPath('data.reviews');

        $book = Book::findOrFail($response->json('data.id'));
        $this->assertSame($this->user->id, $book->user_id);
        $this->assertEqualsCanonicalizing([$this->genre->id, $otherGenre->id], $book->genres->pluck('id')->all());
    }

    /**
     * @return array<string, array{array<string, mixed>, string, string}>
     */
    public static function invalidUserIdProvider(): array
    {
        return [
            '未入力' => [['user_id' => null], 'user_id', 'ユーザーIDを入力してください'],
            '存在しないユーザー' => [['user_id' => 99999], 'user_id', '指定されたユーザーが存在しません'],
            '数字以外' => [['user_id' => 'abc'], 'user_id', '指定されたユーザーが存在しません'],
        ];
    }

    #[DataProvider('invalidUserIdProvider')]
    public function test_user_idが不正だと422を返す(array $override, string $field, string $message): void
    {
        $this->postJson('/api/v1/books', $this->validInput($override))
            ->assertUnprocessable()
            ->assertJsonPath('message', '入力内容に誤りがあります')
            ->assertJsonPath("errors.{$field}", [$message]);

        $this->assertDatabaseCount('books', 0);
    }

    public function test_登録の入力チェックは画面と同じ文言で返す(): void
    {
        Book::factory()->create(['isbn' => '9784000000001']);

        $this->postJson('/api/v1/books', $this->validInput([
            'title' => '',
            'published_date' => now()->addDay()->format('Y-m-d'),
            'genres' => [99999],
        ]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.title', ['タイトルを入力してください'])
            ->assertJsonPath('errors.isbn', ['このISBNは登録済みです'])
            ->assertJsonPath('errors.published_date', ['出版日は過去の日付で入力してください'])
            ->assertJsonValidationErrors(['genres.0' => '選択されたジャンルが存在しません']);
    }

    public function test_acceptヘッダーがなくても入力エラーは_j_s_o_nで返す(): void
    {
        $this->post('/api/v1/books', [])
            ->assertUnprocessable()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonPath('message', '入力内容に誤りがあります');
    }

    // ---------- 更新 ----------

    public function test_書籍を更新すると200で書籍を返し登録者は変わらない(): void
    {
        $book = Book::factory()->hasAttached($this->genre)->create();
        $otherGenre = Genre::factory()->create();
        $originalOwnerId = $book->user_id;

        // user_id を送っても登録者は変わらない
        $input = $this->validInput(['title' => '更新後のタイトル', 'genres' => [$otherGenre->id]]);

        $this->putJson("/api/v1/books/{$book->id}", $input)
            ->assertOk()
            ->assertJsonPath('data.title', '更新後のタイトル')
            ->assertJsonPath('data.user_id', $originalOwnerId)
            ->assertJsonPath('data.genres', [['id' => $otherGenre->id, 'name' => $otherGenre->name]]);

        $book->refresh();
        $this->assertSame('更新後のタイトル', $book->title);
        $this->assertSame($originalOwnerId, $book->user_id);
    }

    public function test_patc_hでも更新でき全項目が必須(): void
    {
        $book = Book::factory()->hasAttached($this->genre)->create();

        $this->patchJson("/api/v1/books/{$book->id}", ['title' => 'タイトルだけ'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['author', 'isbn', 'published_date', 'genres']);

        $this->patchJson("/api/v1/books/{$book->id}", $this->validInput(['title' => 'PATCHで更新']))
            ->assertOk()
            ->assertJsonPath('data.title', 'PATCHで更新');
    }

    public function test_更新時は自分自身の_i_s_b_nを重複扱いしない(): void
    {
        $book = Book::factory()->hasAttached($this->genre)->create(['isbn' => '9784000000001']);

        $this->putJson("/api/v1/books/{$book->id}", $this->validInput())->assertOk();
    }

    public function test_存在しない書籍の更新は404を返す(): void
    {
        $this->putJson('/api/v1/books/99999', $this->validInput())
            ->assertNotFound()
            ->assertExactJson(['message' => '書籍が見つかりません']);
    }

    // ---------- 削除 ----------

    public function test_書籍を削除すると200でメッセージを返す(): void
    {
        $book = Book::factory()->hasAttached($this->genre)->create();
        Review::factory()->for($book)->create();

        $this->deleteJson("/api/v1/books/{$book->id}")
            ->assertOk()
            ->assertExactJson(['message' => '書籍を削除しました']);

        $this->assertModelMissing($book);
        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_存在しない書籍の削除は404を返す(): void
    {
        $this->deleteJson('/api/v1/books/99999')
            ->assertNotFound()
            ->assertExactJson(['message' => '書籍が見つかりません']);
    }

    // ---------- 例外の JSON 化 ----------

    public function test_存在しない_u_r_lは404を返す(): void
    {
        $this->getJson('/api/v1/unknown')
            ->assertNotFound()
            ->assertExactJson(['message' => 'ページが見つかりません']);
    }

    public function test_許可されていないメソッドは405を返す(): void
    {
        $this->postJson('/api/v1/books/1')
            ->assertStatus(405)
            ->assertExactJson(['message' => '許可されていないメソッドです']);
    }

    public function test_予期しないエラーは500で詳細を含めずに返す(): void
    {
        $this->mock(BookService::class)
            ->shouldReceive('create')
            ->andThrow(new RuntimeException('内部の詳細'));

        $this->postJson('/api/v1/books', $this->validInput())
            ->assertStatus(500)
            ->assertExactJson(['message' => 'サーバーエラーが発生しました']);
    }

    public function test_画面側のエラーは_j_s_o_nにならない(): void
    {
        $this->get('/books/99999')
            ->assertNotFound()
            ->assertHeader('Content-Type', 'text/html; charset=UTF-8');
    }
}
