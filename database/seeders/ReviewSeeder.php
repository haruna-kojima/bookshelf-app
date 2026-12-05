<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\User;
use Illuminate\Database\Seeder;

class ReviewSeeder extends Seeder
{
    /**
     * 投入するレビューの総数
     */
    private const TOTAL_REVIEWS = 32;

    /**
     * 1冊あたりのレビュー件数の下限
     */
    private const MIN_REVIEWS_PER_BOOK = 2;

    /**
     * 1冊あたりのレビュー件数の上限
     */
    private const MAX_REVIEWS_PER_BOOK = 4;

    /**
     * 評価の下限
     */
    private const MIN_RATING = 3;

    /**
     * 評価の上限
     */
    private const MAX_RATING = 5;

    /**
     * 書籍ごとのコメント候補（ISBN をキーに、上限件数分を用意）
     *
     * @var array<string, array<int, string>>
     */
    private const COMMENTS_BY_ISBN = [
        '9784101010014' => [
            '猫の視点から人間を観察する設定が新鮮でした。明治の文体に最初は戸惑いましたが、慣れるとユーモアが心地よいです。',
            '苦沙弥先生と友人たちの雑談がとにかく面白い。長い作品なので、少しずつ読み進めるのがおすすめです。',
            '学生時代に読んだときより、大人になってからの方が風刺の効いた部分を楽しめました。',
            '結末は意外でしたが、全体を通して漱石のユーモアのセンスが光る作品だと思います。',
        ],
        '9784422100524' => [
            '「人を批判しない」という原則が一番刺さりました。職場の人間関係で実践しています。',
            '古い本なのに内容がまったく色あせていません。具体的なエピソードが多く読みやすかったです。',
            '相手の名前を覚える、聞き手に回るなど、すぐに試せることが多いのが良いところです。',
            '当たり前のことが書いてあるようで、実際にはできていないことばかりだと気づかされました。',
        ],
        '9784873115658' => [
            '変数名の付け方ひとつでコードの読みやすさが大きく変わることを実感しました。新人エンジニアにおすすめです。',
            'コメントに何を書くべきか、何を書かないべきかの基準がはっきりして、レビューで指摘しやすくなりました。',
            '薄くてすぐ読めるのに、毎日のコーディングにすぐ役立つ内容が詰まっています。',
            'ネストを浅くする工夫など、具体例が多くて理解しやすかったです。チームで輪読しました。',
        ],
        '9784863940246' => [
            '「最優先事項を優先する」の章を読んで、時間の使い方を見直すきっかけになりました。',
            'ボリュームはありますが、何度も読み返す価値のある一冊です。読むたびに新しい気づきがあります。',
            '「刃を研ぐ」という考え方が印象的でした。忙しいときほど自分への投資が大切だと感じます。',
            '仕事だけでなく家族との関係にも応用できる内容で、思っていたより幅広く役立ちました。',
        ],
        '9784101010021' => [
            '主人公のまっすぐな性格が気持ちよく、テンポの良い文章で一気に読めました。',
            '赤シャツや野だいこなど、登場人物のあだ名のセンスが最高です。',
            '痛快な話だと思っていましたが、読み終えると少し切なさも残る作品でした。',
            '漱石作品の入門として最適だと思います。短くて読みやすいです。',
        ],
        '9784309226712' => [
            '「虚構を信じる力」が人類を発展させたという視点に驚きました。歴史の見方が変わります。',
            '農業革命が必ずしも人類を幸せにしなかったという指摘が興味深かったです。',
            '上下巻と長いですが、話の展開が面白く飽きずに読み切れました。',
            '幸福とは何かを考えさせられる終盤が特に良かったです。',
        ],
        '9784048930598' => [
            '関数は小さく、ひとつのことだけを行うべきという原則を改めて意識するようになりました。',
            'サンプルコードは Java ですが、考え方は他の言語でも十分に通用します。',
            '後半のリファクタリングの事例は読むのに根気がいりますが、得るものは多いです。',
            'リーダブルコードを読んだ後に、より深く学びたい人に向いていると思います。',
        ],
        '9784478025819' => [
            '対話形式なので、難しい心理学の話でもすんなり頭に入ってきました。',
            '「課題の分離」という考え方を知って、人間関係の悩みが少し軽くなりました。',
            '青年の反論が読者の疑問を代弁してくれていて、納得しながら読み進められます。',
            '他人の評価を気にしすぎていた自分には耳の痛い内容でしたが、読んでよかったです。',
        ],
        '9784163902302' => [
            '芸人の世界のリアルな空気感が伝わってきて、作者ならではの作品だと感じました。',
            '神谷さんの破天荒さと、徳永の真面目さの対比が印象に残りました。',
            '笑いとは何か、才能とは何かを考えさせられる、静かで深い小説です。',
            'ラストの漫才の場面は胸が熱くなりました。',
        ],
        '9784822289607' => [
            '世界は思っているより良くなっているというデータに、何度も驚かされました。',
            '冒頭のクイズで自分の思い込みに気づかされます。ぜひ答えてから読み進めてほしいです。',
            'ニュースを見るときの姿勢が変わりました。数字の大きさだけで判断しないよう意識しています。',
            'グラフが多くて読みやすく、仕事でデータを扱う人にもおすすめです。',
        ],
        '9784822251468' => [
            'ただの箱がこれほど世界経済を変えたとは知りませんでした。物流への見方が変わります。',
            '港湾労働者や海運会社の抵抗など、新しい仕組みが普及するまでの苦労がよくわかりました。',
            '技術そのものより、標準化することの大切さが印象に残りました。',
            '少し専門的な部分もありますが、ビジネスの歴史として読みごたえがあります。',
        ],
    ];

    /**
     * レビューを投入する
     *
     * 各書籍に2〜4件、合計32件を配分し、投稿者は書籍ごとに重複しないよう選ぶ。
     * 評価は3〜5のランダム。migrate:fresh --seed での実行を前提とする。
     */
    public function run(): void
    {
        $users = User::all();
        $books = Book::orderBy('id')->get();
        $reviewCountsByBookId = $this->distributeReviewCounts($books->pluck('id')->all());

        foreach ($books as $book) {
            $reviewCount = $reviewCountsByBookId[$book->id];
            $reviewers = $users->shuffle()->take($reviewCount);
            $comments = collect(self::COMMENTS_BY_ISBN[$book->isbn])->shuffle()->take($reviewCount)->values();

            foreach ($reviewers->values() as $reviewIndex => $reviewer) {
                $review = $reviewer->reviews()->make([
                    'rating' => random_int(self::MIN_RATING, self::MAX_RATING),
                    'comment' => $comments[$reviewIndex],
                ]);
                $review->book()->associate($book);
                $review->save();
            }
        }
    }

    /**
     * 各書籍に下限件数を割り当てたうえで、残りを上限未満の書籍にランダムに配分する
     *
     * @param  array<int, int>  $bookIds
     * @return array<int, int> 書籍IDをキーとしたレビュー件数
     */
    private function distributeReviewCounts(array $bookIds): array
    {
        $reviewCountsByBookId = array_fill_keys($bookIds, self::MIN_REVIEWS_PER_BOOK);
        $remainingReviews = self::TOTAL_REVIEWS - array_sum($reviewCountsByBookId);

        while ($remainingReviews > 0) {
            $availableBookIds = array_keys(array_filter(
                $reviewCountsByBookId,
                fn (int $reviewCount) => $reviewCount < self::MAX_REVIEWS_PER_BOOK,
            ));
            $selectedBookId = $availableBookIds[array_rand($availableBookIds)];
            $reviewCountsByBookId[$selectedBookId]++;
            $remainingReviews--;
        }

        return $reviewCountsByBookId;
    }
}
