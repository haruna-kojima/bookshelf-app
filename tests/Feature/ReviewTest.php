<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ReviewTest extends TestCase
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

    // ---------- 投稿 ----------

    public function test_レビューを投稿すると書籍詳細へリダイレクトされる(): void
    {
        $this->actingAs($this->user)
            ->post(route('reviews.store', $this->book), ['rating' => 4, 'comment' => '面白かった'])
            ->assertRedirect(route('books.show', $this->book))
            ->assertSessionHas('success', 'レビューを投稿しました');

        $this->assertDatabaseHas('reviews', [
            'user_id' => $this->user->id,
            'book_id' => $this->book->id,
            'rating' => 4,
            'comment' => '面白かった',
        ]);
    }

    public function test_同じ書籍に複数回レビューを投稿できる(): void
    {
        Review::factory()->for($this->user)->for($this->book)->create();

        $this->actingAs($this->user)
            ->post(route('reviews.store', $this->book), ['rating' => 5, 'comment' => '2回目'])
            ->assertSessionHasNoErrors();

        $this->assertSame(2, $this->book->reviews()->where('user_id', $this->user->id)->count());
    }

    public function test_リクエストでuser_idやbook_idを送っても投稿者と書籍は偽装できない(): void
    {
        $otherUser = User::factory()->create();
        $otherBook = Book::factory()->create();

        $this->actingAs($this->user)->post(route('reviews.store', $this->book), [
            'rating' => 3,
            'comment' => '偽装',
            'user_id' => $otherUser->id,
            'book_id' => $otherBook->id,
        ]);

        $this->assertDatabaseHas('reviews', ['comment' => '偽装', 'user_id' => $this->user->id, 'book_id' => $this->book->id]);
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string, 2: string}>
     */
    public static function invalidInputProvider(): array
    {
        return [
            '評価が未選択' => [['rating' => ''], 'rating', '評価を選択してください'],
            '評価が0' => [['rating' => 0], 'rating', '評価は1〜5で選択してください'],
            '評価が6' => [['rating' => 6], 'rating', '評価は1〜5で選択してください'],
            '評価が数字以外' => [['rating' => 'abc'], 'rating', '評価は1〜5で選択してください'],
            '評価が小数' => [['rating' => '3.5'], 'rating', '評価は1〜5で選択してください'],
            'コメントが未入力' => [['comment' => ''], 'comment', 'コメントを入力してください'],
            'コメントが1001文字' => [['comment' => str_repeat('あ', 1001)], 'comment', 'コメントは1000文字以内で入力してください'],
        ];
    }

    #[DataProvider('invalidInputProvider')]
    public function test_投稿時のバリデーション(array $override, string $field, string $message): void
    {
        $input = array_merge(['rating' => 3, 'comment' => 'コメント'], $override);

        $this->actingAs($this->user)
            ->from(route('books.show', $this->book))
            ->post(route('reviews.store', $this->book), $input)
            ->assertRedirect(route('books.show', $this->book))
            ->assertSessionHasErrors([$field => $message]);

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_コメントは1000文字まで投稿できる(): void
    {
        $this->actingAs($this->user)
            ->post(route('reviews.store', $this->book), ['rating' => 1, 'comment' => str_repeat('あ', 1000)])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('reviews', 1);
    }

    // ---------- 編集・更新 ----------

    public function test_本人はレビュー編集画面を表示できる(): void
    {
        $review = Review::factory()->for($this->user)->for($this->book)->create();

        $this->actingAs($this->user)->get(route('reviews.edit', $review))
            ->assertOk()
            ->assertSee($this->book->title);
    }

    public function test_レビューを更新すると書籍詳細へリダイレクトされる(): void
    {
        $review = Review::factory()->for($this->user)->for($this->book)->rating(1)->create();

        $this->actingAs($this->user)
            ->put(route('reviews.update', $review), ['rating' => 5, 'comment' => '読み直したら良かった'])
            ->assertRedirect(route('books.show', $this->book))
            ->assertSessionHas('success', 'レビューを更新しました');

        $this->assertDatabaseHas('reviews', ['id' => $review->id, 'rating' => 5, 'comment' => '読み直したら良かった']);
    }

    public function test_更新時もバリデーションされる(): void
    {
        $review = Review::factory()->for($this->user)->for($this->book)->create();

        $this->actingAs($this->user)
            ->put(route('reviews.update', $review), ['rating' => '', 'comment' => ''])
            ->assertSessionHasErrors([
                'rating' => '評価を選択してください',
                'comment' => 'コメントを入力してください',
            ]);
    }

    public function test_他人のレビューは編集画面を表示できない(): void
    {
        $review = Review::factory()->for($this->book)->create();

        $this->actingAs($this->user)->get(route('reviews.edit', $review))->assertForbidden();
    }

    public function test_他人のレビューは更新できない(): void
    {
        $review = Review::factory()->for($this->book)->create(['comment' => '元のコメント']);

        $this->actingAs($this->user)
            ->put(route('reviews.update', $review), ['rating' => 1, 'comment' => '書き換え'])
            ->assertForbidden();

        $this->assertDatabaseHas('reviews', ['id' => $review->id, 'comment' => '元のコメント']);
    }

    // ---------- 削除 ----------

    public function test_レビューを削除するといいねも削除され書籍詳細へリダイレクトされる(): void
    {
        $review = Review::factory()->for($this->user)->for($this->book)->create();
        User::factory()->create()->likedReviews()->attach($review);

        $this->actingAs($this->user)->delete(route('reviews.destroy', $review))
            ->assertRedirect(route('books.show', $this->book))
            ->assertSessionHas('success', 'レビューを削除しました');

        $this->assertModelMissing($review);
        $this->assertDatabaseMissing('review_likes', ['review_id' => $review->id]);
    }

    public function test_他人のレビューは削除できない(): void
    {
        $review = Review::factory()->for($this->book)->create();

        $this->actingAs($this->user)->delete(route('reviews.destroy', $review))->assertForbidden();

        $this->assertModelExists($review);
    }

    // ---------- 存在しないリソース ----------

    public function test_存在しない書籍へのレビュー投稿は404(): void
    {
        $this->actingAs($this->user)
            ->post(route('reviews.store', 999), ['rating' => 3, 'comment' => 'コメント'])
            ->assertNotFound();

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_存在しないレビューの編集・更新・削除は404(): void
    {
        $this->actingAs($this->user);

        $this->get(route('reviews.edit', 999))->assertNotFound();
        $this->put(route('reviews.update', 999), ['rating' => 3, 'comment' => 'コメント'])->assertNotFound();
        $this->delete(route('reviews.destroy', 999))->assertNotFound();
    }

    // ---------- 未ログイン ----------

    public function test_未ログインではレビューの投稿・編集・更新・削除ができない(): void
    {
        $review = Review::factory()->for($this->book)->create();

        $this->post(route('reviews.store', $this->book), ['rating' => 3, 'comment' => 'x'])->assertRedirect(route('login'));
        $this->get(route('reviews.edit', $review))->assertRedirect(route('login'));
        $this->put(route('reviews.update', $review), ['rating' => 3, 'comment' => 'x'])->assertRedirect(route('login'));
        $this->delete(route('reviews.destroy', $review))->assertRedirect(route('login'));

        $this->assertDatabaseCount('reviews', 1);
    }

    // ---------- 詳細画面の表示 ----------

    public function test_編集・削除ボタンは投稿した本人にだけ表示される(): void
    {
        $review = Review::factory()->for($this->user)->for($this->book)->create();

        // 削除の URL はいいねの URL（/reviews/{id}/like）の前方と一致するため、属性ごと比較する
        $editLink = 'href="'.route('reviews.edit', $review).'"';
        $deleteForm = 'action="'.route('reviews.destroy', $review).'"';

        $this->actingAs($this->user)->get(route('books.show', $this->book))
            ->assertSee($editLink, false)
            ->assertSee($deleteForm, false);

        $this->actingAs(User::factory()->create())->get(route('books.show', $this->book))
            ->assertDontSee($editLink, false)
            ->assertDontSee($deleteForm, false);
    }
}
