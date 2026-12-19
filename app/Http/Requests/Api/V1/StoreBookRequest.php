<?php

namespace App\Http\Requests\Api\V1;

use App\Http\Requests\StoreBookRequest as WebStoreBookRequest;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * 書籍登録API のバリデーション
 *
 * ルールとメッセージは画面からの書籍登録と同じ。
 * API は認証なしのため、登録者を user_id で受け取る（応用機能で Sanctum を導入したらログインユーザーに置き換える）。
 */
class StoreBookRequest extends WebStoreBookRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'user_id' => ['bail', 'required', 'integer', 'exists:users,id'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'user_id.required' => 'ユーザーIDを入力してください',
            'user_id.integer' => '指定されたユーザーが存在しません',
            'user_id.exists' => '指定されたユーザーが存在しません',
        ];
    }
}
