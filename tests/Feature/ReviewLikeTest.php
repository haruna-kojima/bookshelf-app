<?php

namespace Tests\Feature;

use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewLikeTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Review $review;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->review = Review::factory()->create();
    }

    public function test_いいねすると登録され書籍詳細へリダイレクトされる(): void
    {
        $this->actingAs($this->user)->post(route('reviews.like', $this->review))
            ->assertRedirect(route('books.show', $this->review->book_id));

        $this->assertDatabaseHas('review_likes', ['user_id' => $this->user->id, 'review_id' => $this->review->id]);
    }

    public function test_いいね済みのレビューにもう一度送ると取り消される(): void
    {
        $this->user->likedReviews()->attach($this->review);

        $this->actingAs($this->user)->post(route('reviews.like', $this->review))
            ->assertRedirect(route('books.show', $this->review->book_id));

        $this->assertDatabaseMissing('review_likes', ['user_id' => $this->user->id, 'review_id' => $this->review->id]);
    }

    public function test_自分のレビューにもいいねできる(): void
    {
        $ownReview = Review::factory()->for($this->user)->create();

        $this->actingAs($this->user)->post(route('reviews.like', $ownReview));

        $this->assertDatabaseHas('review_likes', ['user_id' => $this->user->id, 'review_id' => $ownReview->id]);
    }

    public function test_いいねは他のユーザーのいいねに影響しない(): void
    {
        $otherUser = User::factory()->create();
        $otherUser->likedReviews()->attach($this->review);

        $this->actingAs($this->user)->post(route('reviews.like', $this->review));
        $this->actingAs($this->user)->post(route('reviews.like', $this->review));

        $this->assertDatabaseHas('review_likes', ['user_id' => $otherUser->id, 'review_id' => $this->review->id]);
        $this->assertDatabaseCount('review_likes', 1);
    }

    public function test_詳細画面にいいね数といいね済みの状態が表示される(): void
    {
        User::factory()->create()->likedReviews()->attach($this->review);
        $this->user->likedReviews()->attach($this->review);

        $this->actingAs($this->user)->get(route('books.show', $this->review->book_id))
            ->assertSee('いいね済み (2)');
    }

    public function test_未ログインではいいねできない(): void
    {
        $this->post(route('reviews.like', $this->review))->assertRedirect(route('login'));

        $this->assertDatabaseCount('review_likes', 0);
    }

    public function test_存在しないレビューへのいいねは404(): void
    {
        $this->actingAs($this->user)->post(route('reviews.like', 999))->assertNotFound();

        $this->assertDatabaseCount('review_likes', 0);
    }
}
