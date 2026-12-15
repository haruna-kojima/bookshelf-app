<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

/**
 * 書籍更新のバリデーション
 *
 * ルールとメッセージは書籍登録と同じ。ISBN の重複チェックだけ自分自身を除外する。
 */
class UpdateBookRequest extends StoreBookRequest
{
    /**
     * ISBN の重複チェックで、更新対象の書籍自身を除外する
     */
    protected function isbnUniqueRule(): Unique
    {
        return Rule::unique('books', 'isbn')->ignore($this->route('book'));
    }
}
