<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FavoriteTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Book $book;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->book = Book::factory()->create();
    }

    // ---------- 付け外し ----------

    public function test_お気に入りに追加すると押した画面に戻る(): void
    {
        $this->actingAs($this->user)
            ->from(route('books.show', $this->book))
            ->post(route('favorites.toggle', $this->book))
            ->assertRedirect(route('books.show', $this->book));

        $this->assertDatabaseHas('favorites', ['user_id' => $this->user->id, 'book_id' => $this->book->id]);
    }

    public function test_お気に入り済みの書籍にもう一度送ると解除される(): void
    {
        $this->user->favoriteBooks()->attach($this->book);

        $this->actingAs($this->user)
            ->from(route('favorites.index'))
            ->post(route('favorites.toggle', $this->book))
            ->assertRedirect(route('favorites.index'));

        $this->assertDatabaseMissing('favorites', ['user_id' => $this->user->id, 'book_id' => $this->book->id]);
    }

    public function test_お気に入りの付け外しは他のユーザーのお気に入りに影響しない(): void
    {
        $otherUser = User::factory()->create();
        $otherUser->favoriteBooks()->attach($this->book);

        $this->actingAs($this->user)->post(route('favorites.toggle', $this->book));
        $this->actingAs($this->user)->post(route('favorites.toggle', $this->book));

        $this->assertDatabaseHas('favorites', ['user_id' => $otherUser->id, 'book_id' => $this->book->id]);
        $this->assertDatabaseCount('favorites', 1);
    }

    public function test_書籍詳細にお気に入り済みの状態が表示される(): void
    {
        $this->actingAs($this->user)->get(route('books.show', $this->book))
            ->assertSee('お気に入りに追加');

        $this->user->favoriteBooks()->attach($this->book);

        $this->actingAs($this->user->fresh())->get(route('books.show', $this->book))
            ->assertSee('お気に入りから削除');
    }

    // ---------- 一覧 ----------

    public function test_お気に入り一覧には自分のお気に入りだけがお気に入りに追加した新しい順で表示される(): void
    {
        $older = Book::factory()->create(['title' => '先に追加した本']);
        $newer = Book::factory()->create(['title' => '後に追加した本']);
        $othersFavorite = Book::factory()->create(['title' => '他人のお気に入り']);

        $this->user->favoriteBooks()->attach($older, ['created_at' => now()->subDay(), 'updated_at' => now()->subDay()]);
        $this->user->favoriteBooks()->attach($newer);
        User::factory()->create()->favoriteBooks()->attach($othersFavorite);

        $this->actingAs($this->user)->get(route('favorites.index'))
            ->assertOk()
            ->assertSeeInOrder(['後に追加した本', '先に追加した本'])
            ->assertDontSee('他人のお気に入り');
    }

    public function test_お気に入りの追加日時が同じ場合は後から追加した順に表示される(): void
    {
        $first = Book::factory()->create(['title' => '1冊目']);
        $second = Book::factory()->create(['title' => '2冊目']);

        $this->user->favoriteBooks()->attach($first, ['created_at' => now(), 'updated_at' => now()]);
        $this->user->favoriteBooks()->attach($second, ['created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($this->user)->get(route('favorites.index'))
            ->assertSeeInOrder(['2冊目', '1冊目']);
    }

    public function test_お気に入り一覧は10件ずつ表示される(): void
    {
        $this->user->favoriteBooks()->attach(Book::factory()->count(11)->create());

        $this->actingAs($this->user)->get(route('favorites.index'))
            ->assertViewHas('books', fn ($books) => $books->count() === 10 && $books->total() === 11);
    }

    public function test_お気に入りがない場合はメッセージが表示される(): void
    {
        $this->actingAs($this->user)->get(route('favorites.index'))
            ->assertSee('お気に入りに登録された書籍はありません。');
    }

    // ---------- 未ログイン ----------

    public function test_未ログインではお気に入りの一覧表示と付け外しができない(): void
    {
        $this->get(route('favorites.index'))->assertRedirect(route('login'));
        $this->post(route('favorites.toggle', $this->book))->assertRedirect(route('login'));

        $this->assertDatabaseCount('favorites', 0);
    }

    public function test_存在しない書籍のお気に入り登録は404(): void
    {
        $this->actingAs($this->user)->post(route('favorites.toggle', 999))->assertNotFound();

        $this->assertDatabaseCount('favorites', 0);
    }
}
