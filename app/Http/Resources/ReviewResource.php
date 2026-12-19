<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * レビューの JSON 表現（書籍詳細API に含める）
 *
 * 投稿者は id と名前だけを返し、メールアドレスなどは含めない。
 * いいね数は withCount('likedByUsers') で読み込んだ件数を使う。
 */
class ReviewResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user' => [
                'id' => $this->user->id,
                'name' => $this->user->name,
            ],
            'rating' => $this->rating,
            'comment' => $this->comment,
            'likes_count' => $this->liked_by_users_count,
            'created_at' => $this->created_at,
        ];
    }
}
