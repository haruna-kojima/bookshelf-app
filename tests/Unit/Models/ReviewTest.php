<?php

namespace Tests\Unit\Models;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_レビューは投稿したユーザーに属する(): void
    {
        $user = User::factory()->create();
        $review = Review::factory()->for($user)->create();

        $this->assertTrue($review->user->is($user));
    }

    public function test_レビューは対象の書籍に属する(): void
    {
        $book = Book::factory()->create();
        $review = Review::factory()->for($book)->create();

        $this->assertTrue($review->book->is($book));
    }

    public function test_レビューにいいねしたユーザーを取得できる(): void
    {
        $review = Review::factory()->create();
        $users = User::factory()->count(2)->create();
        $review->likedByUsers()->attach($users);

        $this->assertEqualsCanonicalizing($users->pluck('id')->all(), $review->likedByUsers->pluck('id')->all());
    }

    public function test_user_idとbook_idは一括代入できない(): void
    {
        $review = new Review(['rating' => 3, 'comment' => 'コメント', 'user_id' => 999, 'book_id' => 999]);

        $this->assertSame('コメント', $review->comment);
        $this->assertNull($review->user_id);
        $this->assertNull($review->book_id);
    }

    public function test_評価は整数として扱われる(): void
    {
        $review = new Review(['rating' => '4']);

        $this->assertSame(4, $review->rating);
    }
}
