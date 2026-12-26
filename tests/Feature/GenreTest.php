<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GenreTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    // ---------- 一覧・詳細 ----------

    public function test_ジャンル一覧に作成の古い順で書籍数とともに表示される(): void
    {
        $novel = Genre::factory()->create(['name' => '小説']);
        Genre::factory()->create(['name' => 'エッセイ']);
        Book::factory()->count(2)->hasAttached($novel)->create();

        $this->actingAs($this->user)->get(route('genres.index'))
            ->assertOk()
            ->assertSeeInOrder(['小説', '2冊', 'エッセイ', '0冊']);
    }

    public function test_ジャンル詳細にそのジャンルの書籍だけが登録の新しい順で表示される(): void
    {
        $genre = Genre::factory()->create(['name' => 'ミステリー']);
        $otherGenre = Genre::factory()->create(['name' => 'SF']);
        Book::factory()->hasAttached($genre)->create(['title' => '古い本', 'created_at' => now()->subDay()]);
        Book::factory()->hasAttached($genre)->hasAttached($otherGenre)->create(['title' => '新しい本']);
        Book::factory()->hasAttached($otherGenre)->create(['title' => '別ジャンルの本']);

        $this->actingAs($this->user)->get(route('genres.show', $genre))
            ->assertOk()
            ->assertSeeInOrder(['新しい本', '古い本'])
            ->assertSee('SF')
            ->assertDontSee('別ジャンルの本');
    }

    public function test_ジャンル詳細の書籍は10件ずつ表示される(): void
    {
        $genre = Genre::factory()->create();
        Book::factory()->count(11)->hasAttached($genre)->create();

        $this->actingAs($this->user)->get(route('genres.show', $genre))
            ->assertViewHas('books', fn ($books) => $books->count() === 10 && $books->total() === 11);
    }

    // ---------- 作成 ----------

    public function test_ジャンルを作成すると一覧へリダイレクトされる(): void
    {
        $this->actingAs($this->user)->get(route('genres.create'))->assertOk();

        $this->actingAs($this->user)->post(route('genres.store'), ['name' => '歴史'])
            ->assertRedirect(route('genres.index'))
            ->assertSessionHas('success', 'ジャンルを作成しました');

        $this->assertDatabaseHas('genres', ['name' => '歴史']);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function invalidNameProvider(): array
    {
        return [
            '未入力' => ['', 'ジャンル名を入力してください'],
            '256文字' => [str_repeat('あ', 256), 'ジャンル名は255文字以内で入力してください'],
            '登録済みの名前' => ['登録済み', 'このジャンル名は既に登録されています'],
        ];
    }

    #[DataProvider('invalidNameProvider')]
    public function test_作成時のバリデーション(string $name, string $message): void
    {
        Genre::factory()->create(['name' => '登録済み']);

        $this->actingAs($this->user)
            ->from(route('genres.create'))
            ->post(route('genres.store'), ['name' => $name])
            ->assertRedirect(route('genres.create'))
            ->assertSessionHasErrors(['name' => $message]);

        $this->assertDatabaseCount('genres', 1);
    }

    public function test_ジャンル名は255文字まで作成できる(): void
    {
        $this->actingAs($this->user)->post(route('genres.store'), ['name' => str_repeat('あ', 255)])
            ->assertSessionHasNoErrors();
    }

    // ---------- 更新 ----------

    public function test_ジャンルを更新すると一覧へリダイレクトされる(): void
    {
        $genre = Genre::factory()->create(['name' => '旧名']);

        $this->actingAs($this->user)->get(route('genres.edit', $genre))->assertOk()->assertSee('旧名');

        $this->actingAs($this->user)->put(route('genres.update', $genre), ['name' => '新名'])
            ->assertRedirect(route('genres.index'))
            ->assertSessionHas('success', 'ジャンルを更新しました');

        $this->assertDatabaseHas('genres', ['id' => $genre->id, 'name' => '新名']);
    }

    public function test_更新時は自分の名前のままでも保存できる(): void
    {
        $genre = Genre::factory()->create(['name' => 'そのまま']);

        $this->actingAs($this->user)->put(route('genres.update', $genre), ['name' => 'そのまま'])
            ->assertSessionHasNoErrors();
    }

    public function test_更新時に他のジャンルと同じ名前にはできない(): void
    {
        Genre::factory()->create(['name' => '既存']);
        $genre = Genre::factory()->create(['name' => '変更前']);

        $this->actingAs($this->user)->put(route('genres.update', $genre), ['name' => '既存'])
            ->assertSessionHasErrors(['name' => 'このジャンル名は既に登録されています']);

        $this->assertDatabaseHas('genres', ['id' => $genre->id, 'name' => '変更前']);
    }

    // ---------- 削除 ----------

    public function test_書籍が紐付いていないジャンルは削除できる(): void
    {
        $genre = Genre::factory()->create();

        $this->actingAs($this->user)->delete(route('genres.destroy', $genre))
            ->assertRedirect(route('genres.index'))
            ->assertSessionHas('success', 'ジャンルを削除しました');

        $this->assertModelMissing($genre);
    }

    public function test_書籍が紐付いているジャンルは削除できずエラーメッセージが表示される(): void
    {
        $genre = Genre::factory()->create();
        Book::factory()->hasAttached($genre)->create();

        $this->actingAs($this->user)->delete(route('genres.destroy', $genre))
            ->assertRedirect(route('genres.index'))
            ->assertSessionHas('error', 'このジャンルには書籍が登録されているため削除できません');

        $this->assertModelExists($genre);
    }

    public function test_事前チェックの直後に書籍が紐付けられても削除されずエラーメッセージが表示される(): void
    {
        $genre = Genre::factory()->create();

        // 事前チェックを通過した後、削除の直前に別の操作で書籍が紐付けられた状況を再現する
        Genre::deleting(function (Genre $deletingGenre) {
            Book::factory()->hasAttached($deletingGenre)->create();
        });

        $this->actingAs($this->user)->delete(route('genres.destroy', $genre))
            ->assertRedirect(route('genres.index'))
            ->assertSessionHas('error', 'このジャンルには書籍が登録されているため削除できません');

        $this->assertModelExists($genre);
    }

    // ---------- 存在しないジャンル ----------

    public function test_存在しないジャンルの詳細・編集・更新・削除は404(): void
    {
        $this->actingAs($this->user);

        $this->get(route('genres.show', 999))->assertNotFound();
        $this->get(route('genres.edit', 999))->assertNotFound();
        $this->put(route('genres.update', 999), ['name' => '新しい名前'])->assertNotFound();
        $this->delete(route('genres.destroy', 999))->assertNotFound();
    }

    // ---------- 未ログイン ----------

    public function test_未ログインではジャンル管理の画面と操作にアクセスできない(): void
    {
        $genre = Genre::factory()->create();

        $this->get(route('genres.index'))->assertRedirect(route('login'));
        $this->get(route('genres.create'))->assertRedirect(route('login'));
        $this->get(route('genres.show', $genre))->assertRedirect(route('login'));
        $this->get(route('genres.edit', $genre))->assertRedirect(route('login'));
        $this->post(route('genres.store'), ['name' => '新規'])->assertRedirect(route('login'));
        $this->put(route('genres.update', $genre), ['name' => '変更'])->assertRedirect(route('login'));
        $this->delete(route('genres.destroy', $genre))->assertRedirect(route('login'));

        $this->assertDatabaseHas('genres', ['id' => $genre->id, 'name' => $genre->name]);
        $this->assertDatabaseCount('genres', 1);
    }
}
