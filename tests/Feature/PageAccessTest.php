<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PageAccessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: string}>
     */
    public static function publicPathProvider(): array
    {
        return [
            'トップ' => ['/'],
            '書籍一覧' => ['/books'],
            'ログイン' => ['/login'],
            '会員登録' => ['/register'],
        ];
    }

    #[DataProvider('publicPathProvider')]
    public function test_ゲストは公開ページを表示できる(string $path): void
    {
        $this->get($path)->assertOk();
    }

    public function test_ゲストは書籍詳細を表示できる(): void
    {
        $book = Book::factory()->create();

        $this->get(route('books.show', $book))->assertOk()->assertSee($book->title);
    }

    public function test_存在しない書籍の詳細は404(): void
    {
        $this->get('/books/999')->assertNotFound();
    }

    public function test_ゲストは書籍登録画面にアクセスするとログイン画面へリダイレクトされる(): void
    {
        $this->get(route('books.create'))->assertRedirect(route('login'));
    }

    public function test_ゲストは書籍編集画面にアクセスするとログイン画面へリダイレクトされる(): void
    {
        $book = Book::factory()->create();

        $this->get(route('books.edit', $book))->assertRedirect(route('login'));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function guestOnlyPathProvider(): array
    {
        return [
            'ログイン' => ['/login'],
            '会員登録' => ['/register'],
        ];
    }

    #[DataProvider('guestOnlyPathProvider')]
    public function test_ログイン済みでログイン画面や会員登録画面にアクセスすると書籍一覧へリダイレクトされる(string $path): void
    {
        $this->actingAs(User::factory()->create())->get($path)->assertRedirect('/books');
    }

    public function test_書籍一覧は10件ずつページネーションされる(): void
    {
        Book::factory()->count(11)->create();

        $this->get('/books')->assertViewHas('books', fn ($books) => $books->count() === 10 && $books->total() === 11);
        $this->get('/books?page=2')->assertViewHas('books', fn ($books) => $books->count() === 1);
    }

    public function test_書籍一覧は登録の新しい順に表示される(): void
    {
        $oldBook = Book::factory()->create(['title' => '古い本', 'created_at' => now()->subDay()]);
        $newBook = Book::factory()->create(['title' => '新しい本', 'created_at' => now()]);

        $this->get('/books')->assertSeeInOrder([$newBook->title, $oldBook->title]);
    }

    public function test_書籍一覧にジャンルと平均評価が表示される(): void
    {
        $genre = Genre::factory()->create(['name' => 'ミステリー']);
        $book = Book::factory()->hasAttached($genre)->create();
        Review::factory()->for($book)->rating(3)->create();
        Review::factory()->for($book)->rating(4)->create();

        $this->get('/books')->assertSee('ミステリー')->assertSee('(3.5)');
    }

    public function test_書籍詳細に書籍情報とレビューが表示される(): void
    {
        $genre = Genre::factory()->create(['name' => '歴史']);
        $book = Book::factory()->hasAttached($genre)->create([
            'author' => 'テスト著者',
            'isbn' => '9784000000001',
            'published_date' => '2020-01-02',
            'description' => 'テストの説明文',
        ]);
        $review = Review::factory()->for($book)->create(['comment' => 'とても良い本でした']);

        $this->get(route('books.show', $book))
            ->assertSee(['テスト著者', '9784000000001', '2020-01-02', '歴史', 'テストの説明文'])
            ->assertSee([$review->user->name, 'とても良い本でした']);
    }

    public function test_書籍詳細の編集ボタンは登録した本人にだけ表示される(): void
    {
        $book = Book::factory()->create();
        $editUrl = route('books.edit', $book);

        $this->actingAs($book->user)->get(route('books.show', $book))->assertSee($editUrl);
        $this->actingAs(User::factory()->create())->get(route('books.show', $book))->assertDontSee($editUrl);
    }
}
