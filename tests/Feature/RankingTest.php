<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RankingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 指定した評価のレビューを付けた書籍を作る
     *
     * @param  array<int, int>  $ratings
     */
    private function createBookWithRatings(string $title, array $ratings): Book
    {
        $book = Book::factory()->create(['title' => $title]);

        foreach ($ratings as $rating) {
            Review::factory()->for($book)->rating($rating)->create();
        }

        return $book;
    }

    public function test_未ログインでもランキングを表示できる(): void
    {
        $this->get(route('ranking.index'))->assertOk();
    }

    public function test_平均評価の高い順に並び平均とレビュー件数が表示される(): void
    {
        $this->createBookWithRatings('平均3の本', [3, 3]);
        $this->createBookWithRatings('平均4.5の本', [4, 5]);
        $this->createBookWithRatings('平均1の本', [1]);

        $this->get(route('ranking.index'))
            ->assertSeeInOrder(['平均4.5の本', '平均3の本', '平均1の本'])
            ->assertSeeInOrder(['4.50', '(2件のレビュー)', '4.5'], false);
    }

    public function test_平均評価が同じ場合はレビュー件数の多い順に並ぶ(): void
    {
        $this->createBookWithRatings('レビュー1件の本', [4]);
        $this->createBookWithRatings('レビュー3件の本', [5, 3, 4]);
        $this->createBookWithRatings('レビュー2件の本', [5, 3]);

        $this->get(route('ranking.index'))
            ->assertSeeInOrder(['レビュー3件の本', 'レビュー2件の本', 'レビュー1件の本']);
    }

    public function test_平均評価とレビュー件数が同じ場合は登録の古い順に並ぶ(): void
    {
        $this->createBookWithRatings('先に登録した本', [5, 3]);
        $this->createBookWithRatings('後に登録した本', [4, 4]);

        $this->get(route('ranking.index'))
            ->assertSeeInOrder(['先に登録した本', '後に登録した本']);
    }

    public function test_平均評価が高ければレビュー件数が少なくても上位になる(): void
    {
        $this->createBookWithRatings('平均4でレビュー3件の本', [4, 4, 4]);
        $this->createBookWithRatings('平均5でレビュー1件の本', [5]);

        $this->get(route('ranking.index'))
            ->assertSeeInOrder(['平均5でレビュー1件の本', '平均4でレビュー3件の本']);
    }

    public function test_レビューのない書籍は表示されない(): void
    {
        $this->createBookWithRatings('レビューありの本', [2]);
        Book::factory()->create(['title' => 'レビューなしの本']);

        $this->get(route('ranking.index'))
            ->assertSee('レビューありの本')
            ->assertDontSee('レビューなしの本');
    }

    public function test_上位10件だけが表示される(): void
    {
        foreach (range(1, 11) as $number) {
            $this->createBookWithRatings("本{$number}", [5]);
        }

        $this->get(route('ranking.index'))
            ->assertViewHas('rankedBooks', fn ($books) => $books->count() === 10
                && $books->first()->title === '本1'
                && $books->last()->title === '本10');
    }

    public function test_レビューのある書籍がない場合はメッセージが表示される(): void
    {
        Book::factory()->create();

        $this->get(route('ranking.index'))
            ->assertSee('まだレビューが投稿された書籍がありません。');
    }
}
