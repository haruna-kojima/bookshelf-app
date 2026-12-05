<?php

namespace Tests\Unit\Models;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookTest extends TestCase
{
    use RefreshDatabase;

    public function test_書籍は登録したユーザーに属する(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->for($user)->create();

        $this->assertTrue($book->user->is($user));
    }

    public function test_書籍は複数のジャンルを持てる(): void
    {
        $genres = Genre::factory()->count(2)->create();
        $book = Book::factory()->hasAttached($genres)->create();

        $this->assertEqualsCanonicalizing($genres->pluck('id')->all(), $book->genres->pluck('id')->all());
    }

    public function test_書籍は複数のレビューを持てる(): void
    {
        $book = Book::factory()->create();
        Review::factory()->count(3)->for($book)->create();

        $this->assertCount(3, $book->reviews);
    }

    public function test_書籍をお気に入りに登録したユーザーを取得できる(): void
    {
        $book = Book::factory()->create();
        $user = User::factory()->create();
        $user->favoriteBooks()->attach($book);

        $this->assertTrue($book->favoritedByUsers->first()->is($user));
    }

    public function test_user_idは一括代入できない(): void
    {
        $book = new Book(['title' => 'タイトル', 'user_id' => 999]);

        $this->assertSame('タイトル', $book->title);
        $this->assertNull($book->user_id);
    }

    public function test_latest_firstは登録の新しい順に並べる(): void
    {
        $oldBook = Book::factory()->create(['created_at' => now()->subDay()]);
        $newBook = Book::factory()->create(['created_at' => now()]);

        $this->assertSame([$newBook->id, $oldBook->id], Book::latestFirst()->pluck('id')->all());
    }

    public function test_latest_firstは登録日時が同じならidの大きい順に並べる(): void
    {
        $createdAt = now();
        $firstBook = Book::factory()->create(['created_at' => $createdAt]);
        $secondBook = Book::factory()->create(['created_at' => $createdAt]);

        $this->assertSame([$secondBook->id, $firstBook->id], Book::latestFirst()->pluck('id')->all());
    }

    public function test_with_list_detailsはジャンルと平均評価を読み込む(): void
    {
        $book = Book::factory()->hasAttached(Genre::factory())->create();
        Review::factory()->for($book)->rating(4)->create();
        Review::factory()->for($book)->rating(5)->create();

        $loadedBook = Book::withListDetails()->find($book->id);

        $this->assertTrue($loadedBook->relationLoaded('genres'));
        $this->assertEquals(4.5, $loadedBook->reviews_avg_rating);
    }

    public function test_with_list_detailsはレビューがなければ平均評価がnull(): void
    {
        $book = Book::factory()->create();

        $this->assertNull(Book::withListDetails()->find($book->id)->reviews_avg_rating);
    }

    public function test_load_detailsはレビューを新しい順に投稿者といいねと一緒に読み込む(): void
    {
        $book = Book::factory()->create();
        $oldReview = Review::factory()->for($book)->create(['created_at' => now()->subDay()]);
        $newReview = Review::factory()->for($book)->create(['created_at' => now()]);

        $book->loadDetails();

        $this->assertSame([$newReview->id, $oldReview->id], $book->reviews->pluck('id')->all());
        $this->assertTrue($book->relationLoaded('genres'));
        $this->assertTrue($book->reviews->first()->relationLoaded('user'));
        $this->assertTrue($book->reviews->first()->relationLoaded('likedByUsers'));
    }
}
