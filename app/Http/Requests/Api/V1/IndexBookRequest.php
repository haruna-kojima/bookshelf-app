<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * 書籍一覧API の検索条件のバリデーション
 *
 * 形式の誤りは 422 を返す。genre_id は存在チェックをせず、存在しないジャンルの場合は検索結果0件を返す。
 */
class IndexBookRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * 書籍一覧は公開のため、誰でも検索できる。
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'keyword' => ['nullable', 'string', 'max:255'],
            'genre_id' => ['nullable', 'integer'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'between:1,100'],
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
            'keyword.string' => 'keywordは文字列で指定してください',
            'keyword.max' => 'keywordは255文字以内で入力してください',
            'genre_id.integer' => 'genre_idは整数で指定してください',
            'page.integer' => 'pageは1以上の整数で指定してください',
            'page.min' => 'pageは1以上の整数で指定してください',
            'per_page.integer' => 'per_pageは1〜100の整数で指定してください',
            'per_page.between' => 'per_pageは1〜100の整数で指定してください',
        ];
    }
}
