<?php

namespace Tests\Unit\Models;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    public function test_ユーザーは登録した書籍を複数持てる(): void
    {
        $user = User::factory()->create();
        Book::factory()->count(2)->for($user)->create();
        Book::factory()->create();

        $this->assertCount(2, $user->books);
    }

    public function test_ユーザーは投稿したレビューを複数持てる(): void
    {
        $user = User::factory()->create();
        Review::factory()->count(2)->for($user)->create();
        Review::factory()->create();

        $this->assertCount(2, $user->reviews);
    }

    public function test_ユーザーのお気に入り書籍を取得できる(): void
    {
        $user = User::factory()->create();
        $books = Book::factory()->count(2)->create();
        $user->favoriteBooks()->attach($books);

        $this->assertEqualsCanonicalizing($books->pluck('id')->all(), $user->favoriteBooks->pluck('id')->all());
    }

    public function test_ユーザーがいいねしたレビューを取得できる(): void
    {
        $user = User::factory()->create();
        $reviews = Review::factory()->count(2)->create();
        $user->likedReviews()->attach($reviews);

        $this->assertEqualsCanonicalizing($reviews->pluck('id')->all(), $user->likedReviews->pluck('id')->all());
    }

    public function test_toggle_favoriteはお気に入りを追加し再度呼ぶと解除する(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $user->toggleFavorite($book);
        $this->assertTrue($user->favoriteBooks()->whereKey($book->id)->exists());

        $user->toggleFavorite($book);
        $this->assertFalse($user->favoriteBooks()->whereKey($book->id)->exists());
    }

    public function test_toggle_review_likeはいいねを追加し再度呼ぶと解除する(): void
    {
        $user = User::factory()->create();
        $review = Review::factory()->create();

        $user->toggleReviewLike($review);
        $this->assertTrue($user->likedReviews()->whereKey($review->id)->exists());

        $user->toggleReviewLike($review);
        $this->assertFalse($user->likedReviews()->whereKey($review->id)->exists());
    }

    public function test_パスワードは配列変換時に含まれない(): void
    {
        $user = User::factory()->create();

        $this->assertArrayNotHasKey('password', $user->toArray());
        $this->assertArrayNotHasKey('remember_token', $user->toArray());
    }
}
