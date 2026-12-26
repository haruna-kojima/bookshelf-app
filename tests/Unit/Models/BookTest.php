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

    public function test_search_by_keywordはタイトルまたは著者の部分一致で絞り込む(): void
    {
        $titleMatch = Book::factory()->create(['title' => 'Laravel入門', 'author' => '山田']);
        $authorMatch = Book::factory()->create(['title' => 'PHP本', 'author' => 'Laravel太郎']);
        Book::factory()->create(['title' => 'Ruby本', 'author' => '鈴木']);

        $this->assertEqualsCanonicalizing(
            [$titleMatch->id, $authorMatch->id],
            Book::searchByKeyword('Laravel')->pluck('id')->all()
        );
    }

    public function test_search_by_keywordはキーワードが空なら絞り込まない(): void
    {
        Book::factory()->count(2)->create();

        $this->assertCount(2, Book::searchByKeyword(null)->get());
        $this->assertCount(2, Book::searchByKeyword('')->get());
    }

    public function test_search_by_keywordはパーセント記号を文字として検索する(): void
    {
        $matchedBook = Book::factory()->create(['title' => '100%わかる本']);
        Book::factory()->create(['title' => '100点の本']);

        $this->assertSame([$matchedBook->id], Book::searchByKeyword('100%')->pluck('id')->all());
    }

    public function test_in_genreは指定したジャンルの書籍に絞り込む(): void
    {
        $genre = Genre::factory()->create();
        $matchedBook = Book::factory()->hasAttached($genre)->create();
        Book::factory()->hasAttached(Genre::factory())->create();

        $this->assertSame([$matchedBook->id], Book::inGenre($genre->id)->pluck('id')->all());
    }

    public function test_in_genreはジャンルの指定がなければ絞り込まない(): void
    {
        Book::factory()->count(2)->create();

        $this->assertCount(2, Book::inGenre(null)->get());
    }

    public function test_in_genreは存在しないジャンルなら0件になる(): void
    {
        Book::factory()->hasAttached(Genre::factory())->create();

        $this->assertCount(0, Book::inGenre(999)->get());
    }

    public function test_ranked_by_average_ratingは平均評価とレビュー件数とidの順に並べる(): void
    {
        $fewerReviewsBook = Book::factory()->create();
        Review::factory()->for($fewerReviewsBook)->rating(4)->create();

        $topBook = Book::factory()->create();
        Review::factory()->for($topBook)->rating(5)->create();

        $moreReviewsBook = Book::factory()->create();
        Review::factory()->count(2)->for($moreReviewsBook)->rating(4)->create();

        $laterSameBook = Book::factory()->create();
        Review::factory()->for($laterSameBook)->rating(4)->create();

        $this->assertSame(
            [$topBook->id, $moreReviewsBook->id, $fewerReviewsBook->id, $laterSameBook->id],
            Book::rankedByAverageRating()->pluck('id')->all()
        );
    }

    public function test_ranked_by_average_ratingはレビューのない書籍を含めない(): void
    {
        $reviewedBook = Book::factory()->create();
        Review::factory()->for($reviewedBook)->rating(3)->create();
        Book::factory()->create();

        $rankedBooks = Book::rankedByAverageRating()->get();

        $this->assertSame([$reviewedBook->id], $rankedBooks->pluck('id')->all());
        $this->assertEquals(3, $rankedBooks->first()->reviews_avg_rating);
        $this->assertSame(1, $rankedBooks->first()->reviews_count);
    }

    public function test_latest_favorited_firstはお気に入りに追加した新しい順に並べる(): void
    {
        $user = User::factory()->create();
        $oldFavoriteBook = Book::factory()->create();
        $newFavoriteBook = Book::factory()->create();
        $user->favoriteBooks()->attach($newFavoriteBook, ['created_at' => now(), 'updated_at' => now()]);
        $user->favoriteBooks()->attach($oldFavoriteBook, ['created_at' => now()->subDay(), 'updated_at' => now()->subDay()]);

        $this->assertSame(
            [$newFavoriteBook->id, $oldFavoriteBook->id],
            $user->favoriteBooks()->latestFavoritedFirst()->pluck('books.id')->all()
        );
    }

    public function test_latest_favorited_firstは追加日時が同じならお気に入りのidの大きい順に並べる(): void
    {
        $user = User::factory()->create();
        $firstFavoriteBook = Book::factory()->create();
        $secondFavoriteBook = Book::factory()->create();
        $favoritedAt = now();
        $user->favoriteBooks()->attach($firstFavoriteBook, ['created_at' => $favoritedAt, 'updated_at' => $favoritedAt]);
        $user->favoriteBooks()->attach($secondFavoriteBook, ['created_at' => $favoritedAt, 'updated_at' => $favoritedAt]);

        $this->assertSame(
            [$secondFavoriteBook->id, $firstFavoriteBook->id],
            $user->favoriteBooks()->latestFavoritedFirst()->pluck('books.id')->all()
        );
    }

    public function test_load_list_detailsはジャンルと平均評価とレビュー件数を読み込む(): void
    {
        $book = Book::factory()->hasAttached(Genre::factory())->create();
        Review::factory()->for($book)->rating(2)->create();
        Review::factory()->for($book)->rating(5)->create();

        $book->loadListDetails();

        $this->assertTrue($book->relationLoaded('genres'));
        $this->assertEquals(3.5, $book->reviews_avg_rating);
        $this->assertSame(2, $book->reviews_count);
    }

    public function test_load_api_detailsはレビューを新しい順に投稿者といいね数と一緒に読み込む(): void
    {
        $book = Book::factory()->create();
        $oldReview = Review::factory()->for($book)->create(['created_at' => now()->subDay()]);
        $newReview = Review::factory()->for($book)->create(['created_at' => now()]);
        $newReview->likedByUsers()->attach(User::factory()->count(2)->create());

        $book->loadApiDetails();

        $this->assertSame([$newReview->id, $oldReview->id], $book->reviews->pluck('id')->all());
        $this->assertTrue($book->relationLoaded('genres'));
        $this->assertSame(2, $book->reviews_count);
        $this->assertTrue($book->reviews->first()->relationLoaded('user'));
        $this->assertSame(2, $book->reviews->first()->liked_by_users_count);
        $this->assertSame(0, $book->reviews->last()->liked_by_users_count);
    }

    public function test_add_reviewは投稿者と書籍を設定してレビューを保存する(): void
    {
        $book = Book::factory()->create();
        $user = User::factory()->create();

        $review = $book->addReview($user, ['rating' => 5, 'comment' => 'とても良い本です']);

        $this->assertModelExists($review);
        $this->assertTrue($review->user->is($user));
        $this->assertTrue($review->book->is($book));
        $this->assertSame(5, $review->rating);
        $this->assertSame('とても良い本です', $review->comment);
    }
}
