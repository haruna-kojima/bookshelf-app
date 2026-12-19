<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Book extends Model
{
    use HasFactory;

    /**
     * 一括代入可能な属性
     *
     * user_id は所有者を偽装されないよう含めず、$user->books()->create() で設定する。
     * published_date は Blade の <input type="date"> にそのまま出力するため、
     * date キャストを付けず Y-m-d 文字列のまま扱う。
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'title',
        'author',
        'isbn',
        'published_date',
        'description',
        'image_url',
    ];

    /**
     * 一覧表示に必要な情報（ジャンル・平均評価）をまとめて読み込む
     */
    public function scopeWithListDetails(Builder $query): void
    {
        $query->with('genres')->withAvg('reviews', 'rating');
    }

    /**
     * タイトルまたは著者にキーワードを含む書籍に絞り込む（キーワードが空なら絞り込まない）
     *
     * キーワード中の % や _ は、LIKE の特殊文字ではなく文字そのものとして検索する。
     */
    public function scopeSearchByKeyword(Builder $query, ?string $keyword): void
    {
        if ($keyword === null || $keyword === '') {
            return;
        }

        $pattern = '%'.addcslashes($keyword, '\\%_').'%';

        $query->where(function (Builder $query) use ($pattern) {
            $query->where('title', 'like', $pattern)->orWhere('author', 'like', $pattern);
        });
    }

    /**
     * 指定したジャンルに属する書籍に絞り込む（ジャンルの指定がなければ絞り込まない）
     *
     * 存在しないジャンルを指定した場合はエラーにせず、該当なし（0件）になる。
     */
    public function scopeInGenre(Builder $query, int|string|null $genreId): void
    {
        if ($genreId === null) {
            return;
        }

        $query->whereHas('genres', fn (Builder $query) => $query->whereKey($genreId));
    }

    /**
     * 登録の新しい順に並べる（登録日時が同じ場合は ID の大きい順）
     *
     * Genre::books() のように中間テーブル（同名の id・created_at を持つ）を結合したクエリでも
     * 列名が曖昧にならないよう、books テーブル名を付けて指定する。
     */
    public function scopeLatestFirst(Builder $query): void
    {
        $query->orderByDesc($query->qualifyColumn('created_at'))
            ->orderByDesc($query->qualifyColumn('id'));
    }

    /**
     * 平均評価の高い順に並べる（平均評価が同じ場合はレビュー件数の多い順、それも同じ場合は ID の小さい順）
     *
     * レビューが1件もない書籍は対象外。平均評価（reviews_avg_rating）とレビュー件数（reviews_count）も読み込む。
     */
    public function scopeRankedByAverageRating(Builder $query): void
    {
        $query->has('reviews')
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->orderByDesc('reviews_avg_rating')
            ->orderByDesc('reviews_count')
            ->orderBy('id');
    }

    /**
     * お気に入りに追加した新しい順に並べる（追加日時が同じ場合はお気に入りの ID の大きい順）
     *
     * User::favoriteBooks() のように favorites テーブルを結合したクエリで使う。
     */
    public function scopeLatestFavoritedFirst(Builder $query): void
    {
        $query->orderByDesc('favorites.created_at')->orderByDesc('favorites.id');
    }

    /**
     * 詳細表示に必要な情報（ジャンル・レビュー・投稿者・いいね）をまとめて読み込む
     *
     * レビューは新しい順（投稿日時が同じ場合は ID の大きい順）に並べる。
     */
    public function loadDetails(): self
    {
        return $this->load([
            'genres',
            'reviews' => fn (HasMany $query) => $query->latest()->orderByDesc('id'),
            'reviews.user',
            'reviews.likedByUsers',
        ]);
    }

    /**
     * API で返す基本情報（ジャンル・平均評価・レビュー件数）を読み込む
     */
    public function loadListDetails(): self
    {
        return $this->load('genres')
            ->loadAvg('reviews', 'rating')
            ->loadCount('reviews');
    }

    /**
     * 書籍詳細API で返す情報（基本情報に加え、投稿者・いいね数つきのレビュー）を読み込む
     *
     * レビューは新しい順（投稿日時が同じ場合は ID の大きい順）に並べる。
     */
    public function loadApiDetails(): self
    {
        return $this->loadListDetails()->load([
            'reviews' => fn (HasMany $query) => $query->latest()->orderByDesc('id')
                ->with('user')
                ->withCount('likedByUsers'),
        ]);
    }

    /**
     * 書籍にレビューを投稿する
     *
     * user_id・book_id は $fillable に含めていないため、リレーション経由で設定する。
     *
     * @param  array{rating: int, comment: string}  $attributes
     */
    public function addReview(User $user, array $attributes): Review
    {
        $review = new Review($attributes);
        $review->user()->associate($user);

        return $this->reviews()->save($review);
    }

    /**
     * 書籍を登録したユーザー
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * 書籍に紐づくジャンル
     */
    public function genres(): BelongsToMany
    {
        return $this->belongsToMany(Genre::class)->withTimestamps();
    }

    /**
     * 書籍へのレビュー
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * 書籍をお気に入りに登録したユーザー
     */
    public function favoritedByUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favorites')->withTimestamps();
    }
}
