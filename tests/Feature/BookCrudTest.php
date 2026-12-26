<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BookCrudTest extends TestCase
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
     * 書籍の正しい入力値
     *
     * @return array<string, mixed>
     */
    private function validInput(array $override = []): array
    {
        return array_merge([
            'title' => 'テストの本',
            'author' => 'テスト著者',
            'isbn' => '9784000000001',
            'published_date' => '2020-01-01',
            'description' => 'テストの説明',
            'image_url' => 'https://example.com/image.jpg',
            'genres' => [$this->genre->id],
        ], $override);
    }

    // ---------- 登録 ----------

    public function test_登録画面に全ジャンルが表示される(): void
    {
        Genre::factory()->count(2)->create();

        $this->actingAs($this->user)->get(route('books.create'))
            ->assertOk()
            ->assertViewHas('genres', fn ($genres) => $genres->count() === 3);
    }

    public function test_書籍を登録するとジャンルが紐付き詳細画面へリダイレクトされる(): void
    {
        $otherGenre = Genre::factory()->create();

        $response = $this->actingAs($this->user)->post(route('books.store'), $this->validInput([
            'genres' => [$this->genre->id, $otherGenre->id],
        ]));

        $book = Book::where('isbn', '9784000000001')->first();
        $response->assertRedirect(route('books.show', $book));
        $response->assertSessionHas('success', '書籍を登録しました');
        $this->assertSame($this->user->id, $book->user_id);
        $this->assertEqualsCanonicalizing([$this->genre->id, $otherGenre->id], $book->genres->pluck('id')->all());
    }

    public function test_説明と画像_ur_lは空でも登録できる(): void
    {
        $this->actingAs($this->user)->post(route('books.store'), $this->validInput([
            'description' => '',
            'image_url' => '',
        ]))->assertSessionHasNoErrors();

        $book = Book::first();
        $this->assertNull($book->description);
        $this->assertNull($book->image_url);
    }

    public function test_出版日は当日なら登録できる(): void
    {
        $this->actingAs($this->user)->post(route('books.store'), $this->validInput([
            'published_date' => now()->format('Y-m-d'),
        ]))->assertSessionHasNoErrors();

        $this->assertDatabaseCount('books', 1);
    }

    public function test_出版日が未来の日付だと登録できない(): void
    {
        $this->actingAs($this->user)->post(route('books.store'), $this->validInput([
            'published_date' => now()->addDay()->format('Y-m-d'),
        ]))->assertSessionHasErrors(['published_date' => '出版日は過去の日付で入力してください']);
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string, 2: string}>
     */
    public static function invalidInputProvider(): array
    {
        return [
            'タイトルが未入力' => [['title' => ''], 'title', 'タイトルを入力してください'],
            'タイトルが256文字' => [['title' => str_repeat('あ', 256)], 'title', 'タイトルは255文字以内で入力してください'],
            '著者が未入力' => [['author' => ''], 'author', '著者を入力してください'],
            '著者が256文字' => [['author' => str_repeat('あ', 256)], 'author', '著者名は255文字以内で入力してください'],
            'ISBNが未入力' => [['isbn' => ''], 'isbn', 'ISBNを入力してください'],
            'ISBNが12桁' => [['isbn' => '978400000000'], 'isbn', 'ISBNは13桁の数字で入力してください'],
            'ISBNが14桁' => [['isbn' => '97840000000012'], 'isbn', 'ISBNは13桁の数字で入力してください'],
            'ISBNが全角数字' => [['isbn' => '９７８４０００００００１'], 'isbn', 'ISBNは13桁の数字で入力してください'],
            'ISBNにハイフン' => [['isbn' => '978-4000000001'], 'isbn', 'ISBNは13桁の数字で入力してください'],
            'ISBNに英字' => [['isbn' => 'abcdefghijklm'], 'isbn', 'ISBNは13桁の数字で入力してください'],
            '出版日が未入力' => [['published_date' => ''], 'published_date', '出版日を入力してください'],
            '出版日が存在しない日付' => [['published_date' => '2024-02-30'], 'published_date', '有効な日付形式で入力してください'],
            '出版日が日付以外の文字' => [['published_date' => 'yesterday'], 'published_date', '有効な日付形式で入力してください'],
            '画像URLの形式が不正' => [['image_url' => 'not-url'], 'image_url', 'URL形式で入力してください'],
            '画像URLが256文字' => [['image_url' => 'https://example.com/'.str_repeat('a', 236)], 'image_url', 'URLは255文字以内で入力してください'],
            'ジャンルが未選択' => [['genres' => []], 'genres', 'ジャンルを選択してください'],
            '存在しないジャンル' => [['genres' => [99999]], 'genres.0', '選択されたジャンルが存在しません'],
        ];
    }

    /**
     * @param  array<string, mixed>  $override
     */
    #[DataProvider('invalidInputProvider')]
    public function test_登録の入力エラー(array $override, string $field, string $message): void
    {
        $response = $this->actingAs($this->user)
            ->from(route('books.create'))
            ->post(route('books.store'), $this->validInput($override));

        $response->assertRedirect(route('books.create'));
        $response->assertSessionHasErrors([$field => $message]);
        $this->assertDatabaseCount('books', 0);
    }

    public function test_登録済みの_isb_nでは登録できない(): void
    {
        Book::factory()->create(['isbn' => '9784000000001']);

        $this->actingAs($this->user)->post(route('books.store'), $this->validInput())
            ->assertSessionHasErrors(['isbn' => 'このISBNは登録済みです']);
    }

    public function test_ゲストは書籍を登録できない(): void
    {
        $this->post(route('books.store'), $this->validInput())->assertRedirect(route('login'));

        $this->assertDatabaseCount('books', 0);
    }

    public function test_ゲストは書籍を更新・削除できない(): void
    {
        $book = Book::factory()->create(['title' => '元のタイトル']);

        $this->put(route('books.update', $book), $this->validInput(['title' => '書き換え']))->assertRedirect(route('login'));
        $this->delete(route('books.destroy', $book))->assertRedirect(route('login'));

        $this->assertDatabaseHas('books', ['id' => $book->id, 'title' => '元のタイトル']);
    }

    // ---------- 編集・更新 ----------

    public function test_本人は編集画面に既存の値が表示される(): void
    {
        $book = Book::factory()->for($this->user)->hasAttached($this->genre)->create();

        $this->actingAs($this->user)->get(route('books.edit', $book))
            ->assertOk()
            ->assertSee($book->title)
            ->assertSee($book->isbn);
    }

    public function test_本人は書籍を更新でき詳細画面へリダイレクトされる(): void
    {
        $book = Book::factory()->for($this->user)->hasAttached($this->genre)->create();
        $newGenre = Genre::factory()->create();

        $response = $this->actingAs($this->user)->put(route('books.update', $book), $this->validInput([
            'title' => '更新後のタイトル',
            'genres' => [$newGenre->id],
        ]));

        $response->assertRedirect(route('books.show', $book));
        $response->assertSessionHas('success', '書籍情報を更新しました');
        $book->refresh();
        $this->assertSame('更新後のタイトル', $book->title);
        $this->assertSame([$newGenre->id], $book->genres->pluck('id')->all());
    }

    public function test_更新時は自分の_isb_nのままでも重複エラーにならない(): void
    {
        $book = Book::factory()->for($this->user)->create(['isbn' => '9784000000001']);

        $this->actingAs($this->user)->put(route('books.update', $book), $this->validInput(['isbn' => '9784000000001']))
            ->assertSessionHasNoErrors();
    }

    public function test_更新時に他の書籍の_isb_nは使えない(): void
    {
        Book::factory()->create(['isbn' => '9784000000002']);
        $book = Book::factory()->for($this->user)->create(['isbn' => '9784000000001']);

        $this->actingAs($this->user)->put(route('books.update', $book), $this->validInput(['isbn' => '9784000000002']))
            ->assertSessionHasErrors(['isbn' => 'このISBNは登録済みです']);
    }

    /**
     * @param  array<string, mixed>  $override
     */
    #[DataProvider('invalidInputProvider')]
    public function test_更新の入力エラー(array $override, string $field, string $message): void
    {
        $book = Book::factory()->for($this->user)->hasAttached($this->genre)->create(['title' => '元のタイトル']);

        $response = $this->actingAs($this->user)
            ->from(route('books.edit', $book))
            ->put(route('books.update', $book), $this->validInput(['title' => '更新後のタイトル', ...$override]));

        $response->assertRedirect(route('books.edit', $book));
        $response->assertSessionHasErrors([$field => $message]);
        $this->assertSame('元のタイトル', $book->refresh()->title);
    }

    public function test_他人は編集画面を表示できない(): void
    {
        $book = Book::factory()->create();

        $this->actingAs($this->user)->get(route('books.edit', $book))->assertForbidden();
    }

    public function test_他人は書籍を更新できない(): void
    {
        $book = Book::factory()->create(['title' => '元のタイトル']);

        $this->actingAs($this->user)->put(route('books.update', $book), $this->validInput(['title' => '書き換え']))
            ->assertForbidden();

        $this->assertSame('元のタイトル', $book->refresh()->title);
    }

    // ---------- 削除 ----------

    public function test_本人は書籍を削除でき関連データも削除される(): void
    {
        $book = Book::factory()->for($this->user)->hasAttached($this->genre)->create();
        $review = Review::factory()->for($book)->create();
        $otherUser = User::factory()->create();
        $otherUser->favoriteBooks()->attach($book);
        $otherUser->likedReviews()->attach($review);

        $response = $this->actingAs($this->user)->delete(route('books.destroy', $book));

        $response->assertRedirect(route('books.index'));
        $response->assertSessionHas('success', '書籍を削除しました');
        $this->assertModelMissing($book);
        $this->assertModelMissing($review);
        $this->assertDatabaseMissing('book_genre', ['book_id' => $book->id]);
        $this->assertDatabaseMissing('favorites', ['book_id' => $book->id]);
        $this->assertDatabaseMissing('review_likes', ['review_id' => $review->id]);
        $this->assertModelExists($this->genre);
    }

    public function test_他人は書籍を削除できない(): void
    {
        $book = Book::factory()->create();

        $this->actingAs($this->user)->delete(route('books.destroy', $book))->assertForbidden();

        $this->assertModelExists($book);
    }
}
