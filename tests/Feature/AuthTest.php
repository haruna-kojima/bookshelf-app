<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 会員登録の正しい入力値
     *
     * @return array<string, string>
     */
    private function validRegisterInput(): array
    {
        return [
            'name' => '山田太郎',
            'email' => 'yamada@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];
    }

    public function test_会員登録するとユーザーが作成されログインして書籍一覧へリダイレクトされる(): void
    {
        $response = $this->post('/register', $this->validRegisterInput());

        $response->assertRedirect('/books');
        $this->assertAuthenticated();

        $user = User::where('email', 'yamada@example.com')->first();
        $this->assertSame('山田太郎', $user->name);
        $this->assertTrue(Hash::check('password123', $user->password));
    }

    /**
     * @return array<string, array{0: array<string, string>, 1: string, 2: string}>
     */
    public static function invalidRegisterInputProvider(): array
    {
        return [
            '名前が未入力' => [['name' => ''], 'name', 'お名前を入力してください'],
            '名前が256文字' => [['name' => str_repeat('あ', 256)], 'name', 'お名前は255文字以内で入力してください'],
            'メールが未入力' => [['email' => ''], 'email', 'メールアドレスを入力してください'],
            'メールの形式が不正' => [['email' => 'not-email'], 'email', 'メールアドレスはメール形式で入力してください'],
            'メールが256文字' => [['email' => str_repeat('a', 244).'@example.com'], 'email', 'メールアドレスは255文字以内で入力してください'],
            'パスワードが未入力' => [['password' => '', 'password_confirmation' => ''], 'password', 'パスワードを入力してください'],
            'パスワードが7文字' => [['password' => '1234567', 'password_confirmation' => '1234567'], 'password', 'パスワードは8文字以上で入力してください'],
            'パスワードが256文字' => [['password' => str_repeat('a', 256), 'password_confirmation' => str_repeat('a', 256)], 'password', 'パスワードは255文字以内で入力してください'],
            '確認用パスワードが不一致' => [['password_confirmation' => 'different123'], 'password', 'パスワードが一致していません'],
        ];
    }

    /**
     * @param  array<string, string>  $override
     */
    #[DataProvider('invalidRegisterInputProvider')]
    public function test_会員登録の入力エラー(array $override, string $field, string $message): void
    {
        $response = $this->from('/register')->post('/register', array_merge($this->validRegisterInput(), $override));

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors([$field => $message]);
        $this->assertGuest();
    }

    public function test_登録済みのメールアドレスでは会員登録できない(): void
    {
        User::factory()->create(['email' => 'yamada@example.com']);

        $response = $this->post('/register', $this->validRegisterInput());

        $response->assertSessionHasErrors(['email' => 'このアドレスは登録済みです']);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_正しいメールアドレスとパスワードでログインできる(): void
    {
        $user = User::factory()->create(['password' => Hash::make('password123')]);

        $response = $this->post('/login', ['email' => $user->email, 'password' => 'password123']);

        $response->assertRedirect('/books');
        $this->assertAuthenticatedAs($user);
    }

    /**
     * @return array<string, array{0: array<string, string>, 1: string, 2: string}>
     */
    public static function invalidLoginInputProvider(): array
    {
        return [
            'メールが未入力' => [['email' => '', 'password' => 'password123'], 'email', 'メールアドレスを入力してください'],
            'メールの形式が不正' => [['email' => 'not-email', 'password' => 'password123'], 'email', 'メールアドレスはメール形式で入力してください'],
            'パスワードが未入力' => [['email' => 'user@example.com', 'password' => ''], 'password', 'パスワードを入力してください'],
        ];
    }

    /**
     * @param  array<string, string>  $input
     */
    #[DataProvider('invalidLoginInputProvider')]
    public function test_ログインの入力エラー(array $input, string $field, string $message): void
    {
        $response = $this->from('/login')->post('/login', $input);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors([$field => $message]);
        $this->assertGuest();
    }

    public function test_パスワードが違うとログインできない(): void
    {
        $user = User::factory()->create(['password' => Hash::make('password123')]);

        $response = $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'wrong-password']);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors(['email' => 'メールアドレスまたはパスワードが違います']);
        $this->assertGuest();
    }

    public function test_ログインに1分間で5回失敗すると6回目は429になる(): void
    {
        $input = ['email' => 'throttle@example.com', 'password' => Str::random(10)];

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post('/login', $input)->assertRedirect();
        }

        $this->post('/login', $input)->assertTooManyRequests();
    }

    public function test_ログアウトするとログイン画面へリダイレクトされる(): void
    {
        $this->actingAs(User::factory()->create());

        $response = $this->post('/logout');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_未ログインでログアウトするとログイン画面へリダイレクトされる(): void
    {
        $this->post('/logout')->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_ログイン済みで会員登録を送信すると書籍一覧へリダイレクトされユーザーは作成されない(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/register', $this->validRegisterInput())->assertRedirect('/books');

        $this->assertDatabaseCount('users', 1);
        $this->assertAuthenticatedAs($user);
    }

    public function test_ログイン済みでログインを送信すると書籍一覧へリダイレクトされ別のユーザーに切り替わらない(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create(['password' => Hash::make('password123')]);

        $this->actingAs($user)
            ->post('/login', ['email' => $otherUser->email, 'password' => 'password123'])
            ->assertRedirect('/books');

        $this->assertAuthenticatedAs($user);
    }

    public function test_ログインが必要な画面から誘導されてログインすると元の画面へ戻る(): void
    {
        $user = User::factory()->create(['password' => Hash::make('password123')]);

        $this->get(route('books.create'))->assertRedirect(route('login'));

        $this->post('/login', ['email' => $user->email, 'password' => 'password123'])
            ->assertRedirect(route('books.create'));
        $this->assertAuthenticatedAs($user);
    }
}
