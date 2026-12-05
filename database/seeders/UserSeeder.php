<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * 初期ユーザー
     *
     * @var array<int, array{name: string, email: string}>
     */
    private const USERS = [
        ['name' => '山田太郎', 'email' => 'yamada@example.com'],
        ['name' => '鈴木花子', 'email' => 'suzuki@example.com'],
        ['name' => '田中一郎', 'email' => 'tanaka@example.com'],
        ['name' => '佐藤美咲', 'email' => 'sato@example.com'],
        ['name' => '高橋健太', 'email' => 'takahashi@example.com'],
    ];

    /**
     * 初期ユーザーのパスワード
     */
    private const DEFAULT_PASSWORD = 'password';

    /**
     * ユーザーを投入する（email の重複を防ぐため firstOrCreate を使用）
     */
    public function run(): void
    {
        foreach (self::USERS as $user) {
            User::firstOrCreate(
                ['email' => $user['email']],
                [
                    'name' => $user['name'],
                    'password' => Hash::make(self::DEFAULT_PASSWORD),
                ],
            );
        }
    }
}
