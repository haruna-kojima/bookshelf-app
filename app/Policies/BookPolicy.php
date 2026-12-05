<?php

namespace App\Policies;

use App\Models\Book;
use App\Models\User;

/**
 * 書籍の認可
 *
 * 編集・更新・削除は書籍を登録した本人のみ許可する。
 * 一覧・詳細は公開、登録はログインしていれば誰でも可能なため、ここでは定義しない。
 */
class BookPolicy
{
    /**
     * 書籍を編集・更新できるか
     */
    public function update(User $user, Book $book): bool
    {
        return $user->id === $book->user_id;
    }

    /**
     * 書籍を削除できるか
     */
    public function delete(User $user, Book $book): bool
    {
        return $user->id === $book->user_id;
    }
}
