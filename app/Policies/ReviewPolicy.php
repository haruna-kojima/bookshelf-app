<?php

namespace App\Policies;

use App\Models\Review;
use App\Models\User;

/**
 * レビューの認可
 *
 * 編集・更新・削除はレビューを投稿した本人のみ許可する。
 * 投稿といいねはログインしていれば誰でも可能なため、ここでは定義しない。
 */
class ReviewPolicy
{
    /**
     * レビューを編集・更新できるか
     */
    public function update(User $user, Review $review): bool
    {
        return $user->id === $review->user_id;
    }

    /**
     * レビューを削除できるか
     */
    public function delete(User $user, Review $review): bool
    {
        return $user->id === $review->user_id;
    }
}
