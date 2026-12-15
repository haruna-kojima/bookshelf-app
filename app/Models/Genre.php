<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\QueryException;

class Genre extends Model
{
    use HasFactory;

    /**
     * 一括代入可能な属性
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
    ];

    /**
     * MySQL の「参照されている行は削除できない」外部キー制約違反のエラー番号
     */
    private const FOREIGN_KEY_RESTRICT_ERROR = 1451;

    /**
     * 書籍が紐付いていない場合だけジャンルを削除する
     *
     * 事前に紐付きを確認し、確認の直後に書籍が紐付けられた場合も
     * book_genre の外部キー制約（restrictOnDelete）による削除失敗を捕捉して false を返す。
     *
     * @return bool 削除できた場合は true、書籍が紐付いているため削除しなかった場合は false
     */
    public function deleteIfNoBooks(): bool
    {
        if ($this->books()->exists()) {
            return false;
        }

        try {
            $this->delete();
        } catch (QueryException $exception) {
            if (($exception->errorInfo[1] ?? null) === self::FOREIGN_KEY_RESTRICT_ERROR) {
                return false;
            }

            throw $exception;
        }

        return true;
    }

    /**
     * ジャンルに紐づく書籍
     */
    public function books(): BelongsToMany
    {
        return $this->belongsToMany(Book::class)->withTimestamps();
    }
}
