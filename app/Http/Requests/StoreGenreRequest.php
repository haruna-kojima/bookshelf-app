<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class StoreGenreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * ジャンルは共有データのため、ログインしていれば誰でも作成・更新できる（ログインは auth ミドルウェアで確認済み）。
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
            'name' => ['required', 'string', 'max:255', $this->nameUniqueRule()],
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
            'name.required' => 'ジャンル名を入力してください',
            'name.string' => 'ジャンル名を入力してください',
            'name.max' => 'ジャンル名は255文字以内で入力してください',
            'name.unique' => 'このジャンル名は既に登録されています',
        ];
    }

    /**
     * ジャンル名の重複チェックのルール（更新時は自分自身を除外するためオーバーライドする）
     */
    protected function nameUniqueRule(): Unique
    {
        return Rule::unique('genres', 'name');
    }
}
