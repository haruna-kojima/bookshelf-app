<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    /**
     * ユーザーが登録した書籍
     */
    public function books(): HasMany
    {
        return $this->hasMany(Book::class);
    }

    /**
     * ユーザーが投稿したレビュー
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * ユーザーのお気に入り書籍
     */
    public function favoriteBooks(): BelongsToMany
    {
        return $this->belongsToMany(Book::class, 'favorites')->withTimestamps();
    }

    /**
     * 書籍のお気に入りを付け外しする
     *
     * ボタンの連打などで同じお気に入りが同時に追加された場合は、unique 制約違反を無視する
     * （先に追加された方が残るため、結果は「お気に入り済み」で変わらない）。
     */
    public function toggleFavorite(Book $book): void
    {
        try {
            $this->favoriteBooks()->toggle($book);
        } catch (UniqueConstraintViolationException) {
            // 既にお気に入り済みなので何もしない
        }
    }

    /**
     * ユーザーが「いいね」したレビュー
     */
    public function likedReviews(): BelongsToMany
    {
        return $this->belongsToMany(Review::class, 'review_likes')->withTimestamps();
    }

    /**
     * レビューへのいいねを付け外しする
     *
     * ボタンの連打などで同じいいねが同時に追加された場合は、unique 制約違反を無視する
     * （先に追加された方が残るため、結果は「いいね済み」で変わらない）。
     */
    public function toggleReviewLike(Review $review): void
    {
        try {
            $this->likedReviews()->toggle($review);
        } catch (UniqueConstraintViolationException) {
            // 既にいいね済みなので何もしない
        }
    }
}
