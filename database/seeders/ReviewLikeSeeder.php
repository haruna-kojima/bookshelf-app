<?php

namespace Database\Seeders;

use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;

class ReviewLikeSeeder extends Seeder
{
    /**
     * 1レビューあたりのいいね件数の下限
     */
    private const MIN_LIKES_PER_REVIEW = 0;

    /**
     * 1レビューあたりのいいね件数の上限
     */
    private const MAX_LIKES_PER_REVIEW = 3;

    /**
     * いいねを投入する（各レビューに0〜3人、投稿者本人は除く）
     */
    public function run(): void
    {
        $userIds = User::pluck('id');

        foreach (Review::all() as $review) {
            $likeCount = random_int(self::MIN_LIKES_PER_REVIEW, self::MAX_LIKES_PER_REVIEW);
            $likerIds = $userIds->reject(fn (int $userId) => $userId === $review->user_id)
                ->random($likeCount)
                ->all();

            $review->likedByUsers()->syncWithoutDetaching($likerIds);
        }
    }
}
