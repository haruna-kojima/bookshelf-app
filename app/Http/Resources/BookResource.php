<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * 書籍の JSON 表現
 *
 * 平均評価（reviews_avg_rating）とレビュー件数（reviews_count）は、
 * withAvg・withCount（または loadAvg・loadCount）で読み込んでおく。
 * レビュー一覧は、レビューを読み込んだ場合（書籍詳細API）だけ含める。
 */
class BookResource extends JsonResource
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
            'title' => $this->title,
            'author' => $this->author,
            'isbn' => $this->isbn,
            'published_date' => $this->published_date,
            'description' => $this->description,
            'image_url' => $this->image_url,
            'user_id' => $this->user_id,
            'genres' => GenreResource::collection($this->whenLoaded('genres')),
            'average_rating' => $this->averageRating(),
            'reviews_count' => $this->reviews_count,
            'reviews' => ReviewResource::collection($this->whenLoaded('reviews')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    /**
     * 平均評価（小数第一位まで。レビューがない場合は null）
     */
    private function averageRating(): ?float
    {
        if ($this->reviews_avg_rating === null) {
            return null;
        }

        return round((float) $this->reviews_avg_rating, 1);
    }
}
