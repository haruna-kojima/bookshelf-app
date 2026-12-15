<?php

namespace App\Http\Controllers;

use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewLikeController extends Controller
{
    /**
     * レビューへのいいねを付け外しする
     *
     * いいね済みなら取り消し、未いいねなら追加する。自分のレビューにもいいねできる。
     */
    public function toggle(Request $request, Review $review): RedirectResponse
    {
        $request->user()->toggleReviewLike($review);

        return redirect()->route('books.show', $review->book_id);
    }
}
