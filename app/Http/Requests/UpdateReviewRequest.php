<?php

namespace App\Http\Requests;

/**
 * レビュー更新のバリデーション
 *
 * ルールとメッセージはレビュー投稿と同じ。本人確認はコントローラーで ReviewPolicy を使って行う。
 */
class UpdateReviewRequest extends StoreReviewRequest {}
