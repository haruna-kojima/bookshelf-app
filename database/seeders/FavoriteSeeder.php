<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\User;
use Illuminate\Database\Seeder;

class FavoriteSeeder extends Seeder
{
    /**
     * 1ユーザーあたりのお気に入り件数の下限
     */
    private const MIN_FAVORITES_PER_USER = 3;

    /**
     * 1ユーザーあたりのお気に入り件数の上限
     */
    private const MAX_FAVORITES_PER_USER = 5;

    /**
     * お気に入りを投入する（各ユーザーに3〜5冊をランダムに設定）
     */
    public function run(): void
    {
        $bookIds = Book::pluck('id');

        foreach (User::all() as $user) {
            $favoriteCount = random_int(self::MIN_FAVORITES_PER_USER, self::MAX_FAVORITES_PER_USER);

            $user->favoriteBooks()->syncWithoutDetaching($bookIds->random($favoriteCount)->all());
        }
    }
}
