<?php

namespace Database\Seeders;

use App\Models\Genre;
use Illuminate\Database\Seeder;

class GenreSeeder extends Seeder
{
    /**
     * 固定のジャンルマスタ
     *
     * @var array<int, string>
     */
    private const GENRE_NAMES = [
        '小説',
        'ビジネス',
        '技術書',
        '自己啓発',
        'エッセイ',
        '歴史',
        '科学',
        '芸術',
        '料理',
        '旅行',
    ];

    /**
     * ジャンルを投入する（name の重複を防ぐため firstOrCreate を使用）
     */
    public function run(): void
    {
        foreach (self::GENRE_NAMES as $genreName) {
            Genre::firstOrCreate(['name' => $genreName]);
        }
    }
}
