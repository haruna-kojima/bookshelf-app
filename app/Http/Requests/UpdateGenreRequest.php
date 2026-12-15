<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

/**
 * ジャンル更新のバリデーション
 *
 * ルールとメッセージはジャンル作成と同じ。ジャンル名の重複チェックだけ自分自身を除外する。
 */
class UpdateGenreRequest extends StoreGenreRequest
{
    /**
     * ジャンル名の重複チェックで、更新対象のジャンル自身を除外する
     */
    protected function nameUniqueRule(): Unique
    {
        return Rule::unique('genres', 'name')->ignore($this->route('genre'));
    }
}
