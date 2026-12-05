<?php

namespace Database\Seeders;

use App\Models\Genre;
use App\Models\User;
use Illuminate\Database\Seeder;

class BookSeeder extends Seeder
{
    /**
     * 画像URLのテンプレート（{number} は 1〜11 の通し番号）
     */
    private const IMAGE_URL_TEMPLATE = 'https://placehold.co/200x300/e2e8f0/475569?text={number}';

    /**
     * 初期書籍データ
     *
     * @var array<int, array{title: string, author: string, isbn: string, published_date: string, description: string, genres: array<int, string>}>
     */
    private const BOOKS = [
        [
            'title' => '吾輩は猫である',
            'author' => '夏目漱石',
            'isbn' => '9784101010014',
            'published_date' => '1905-01-01',
            'description' => '中学教師・苦沙弥先生の家に住みついた名前のない猫の目を通して、明治の知識人たちの姿をユーモラスに描いた夏目漱石のデビュー作。',
            'genres' => ['小説'],
        ],
        [
            'title' => '人を動かす',
            'author' => 'D・カーネギー',
            'isbn' => '9784422100524',
            'published_date' => '1936-10-01',
            'description' => '人に好かれ、人を説得し、人を変えるための原則を豊富な実例とともに紹介する、人間関係の古典的名著。',
            'genres' => ['ビジネス', '自己啓発'],
        ],
        [
            'title' => 'リーダブルコード',
            'author' => 'Dustin Boswell',
            'isbn' => '9784873115658',
            'published_date' => '2012-06-23',
            'description' => '名前の付け方、コメントの書き方、制御フローの整理など、読みやすいコードを書くための実践的なテクニックをまとめた一冊。',
            'genres' => ['技術書'],
        ],
        [
            'title' => '7つの習慣',
            'author' => 'スティーブン・R・コヴィー',
            'isbn' => '9784863940246',
            'published_date' => '2013-08-30',
            'description' => '人格を土台とした成功の原則を「7つの習慣」として体系化し、私的成功から公的成功へと至る道筋を示す自己啓発書。',
            'genres' => ['ビジネス', '自己啓発'],
        ],
        [
            'title' => '坊っちゃん',
            'author' => '夏目漱石',
            'isbn' => '9784101010021',
            'published_date' => '1906-04-01',
            'description' => '無鉄砲で正義感の強い江戸っ子の青年が、四国の中学校に数学教師として赴任し、さまざまな騒動を巻き起こす痛快な物語。',
            'genres' => ['小説'],
        ],
        [
            'title' => 'サピエンス全史',
            'author' => 'ユヴァル・ノア・ハラリ',
            'isbn' => '9784309226712',
            'published_date' => '2016-09-08',
            'description' => '認知革命・農業革命・科学革命という3つの転換点から、ホモ・サピエンスが世界を支配するに至った歴史を読み解く。',
            'genres' => ['歴史', '科学'],
        ],
        [
            'title' => 'Clean Code',
            'author' => 'Robert C. Martin',
            'isbn' => '9784048930598',
            'published_date' => '2017-12-18',
            'description' => '保守しやすく読みやすいコードを書くための原則とプラクティスを、具体的なコード例とリファクタリングを通して解説する。',
            'genres' => ['技術書'],
        ],
        [
            'title' => '嫌われる勇気',
            'author' => '岸見一郎・古賀史健',
            'isbn' => '9784478025819',
            'published_date' => '2013-12-13',
            'description' => 'アドラー心理学の教えを、哲人と青年の対話形式でわかりやすく解説し、自由で幸福に生きるためのヒントを示す。',
            'genres' => ['自己啓発'],
        ],
        [
            'title' => '火花',
            'author' => '又吉直樹',
            'isbn' => '9784163902302',
            'published_date' => '2015-03-11',
            'description' => '売れない芸人の徳永と、彼が師と仰ぐ先輩芸人・神谷との交流を通して、笑いと生き方を問う芥川賞受賞作。',
            'genres' => ['小説'],
        ],
        [
            'title' => 'FACTFULNESS',
            'author' => 'ハンス・ロスリング',
            'isbn' => '9784822289607',
            'published_date' => '2019-01-11',
            'description' => '人が陥りがちな10の思い込みを取り上げ、データに基づいて世界を正しく見る習慣を身につけるための一冊。',
            'genres' => ['ビジネス', '科学'],
        ],
        [
            'title' => 'コンテナ物語',
            'author' => 'マルク・レビンソン',
            'isbn' => '9784822251468',
            'published_date' => '2007-01-18',
            'description' => '鉄の箱「コンテナ」の誕生が物流を劇的に変え、世界経済のあり方まで変えていった過程をたどるノンフィクション。',
            'genres' => ['ビジネス', '歴史'],
        ],
    ];

    /**
     * 書籍を投入する（ISBN の重複を防ぐため firstOrCreate、ジャンル紐付けは sync を使用）
     */
    public function run(): void
    {
        $registrant = User::first();
        $genreIdsByName = Genre::pluck('id', 'name');

        foreach (self::BOOKS as $index => $bookData) {
            $book = $registrant->books()->firstOrCreate(
                ['isbn' => $bookData['isbn']],
                [
                    'title' => $bookData['title'],
                    'author' => $bookData['author'],
                    'published_date' => $bookData['published_date'],
                    'description' => $bookData['description'],
                    'image_url' => str_replace('{number}', (string) ($index + 1), self::IMAGE_URL_TEMPLATE),
                ],
            );

            $genreIds = collect($bookData['genres'])
                ->map(fn (string $genreName) => $genreIdsByName[$genreName])
                ->all();

            $book->genres()->sync($genreIds);
        }
    }
}
