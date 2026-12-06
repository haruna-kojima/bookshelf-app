<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class StoreBookRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * 書籍の登録はログインしていれば誰でも可能（ログインは auth ミドルウェアで確認済み）。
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
            'title' => ['required', 'string', 'max:255'],
            'author' => ['required', 'string', 'max:255'],
            'isbn' => ['required', 'digits:13', $this->isbnUniqueRule()],
            'published_date' => ['bail', 'required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'description' => ['nullable', 'string'],
            'image_url' => ['nullable', 'url', 'max:255'],
            'genres' => ['required', 'array'],
            'genres.*' => ['integer', 'exists:genres,id'],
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
            'title.required' => 'タイトルを入力してください',
            'title.string' => 'タイトルを入力してください',
            'title.max' => 'タイトルは255文字以内で入力してください',
            'author.required' => '著者を入力してください',
            'author.string' => '著者を入力してください',
            'author.max' => '著者名は255文字以内で入力してください',
            'isbn.required' => 'ISBNを入力してください',
            'isbn.digits' => 'ISBNは13桁の数字で入力してください',
            'isbn.unique' => 'このISBNは登録済みです',
            'published_date.required' => '出版日を入力してください',
            'published_date.date_format' => '有効な日付形式で入力してください',
            'published_date.before_or_equal' => '出版日は過去の日付で入力してください',
            'description.string' => '説明は文字で入力してください',
            'image_url.url' => 'URL形式で入力してください',
            'image_url.max' => 'URLは255文字以内で入力してください',
            'genres.required' => 'ジャンルを選択してください',
            'genres.array' => 'ジャンルを選択してください',
            'genres.*.integer' => '選択されたジャンルが存在しません',
            'genres.*.exists' => '選択されたジャンルが存在しません',
        ];
    }

    /**
     * ISBN の重複チェックのルール（更新時は自分自身を除外するためオーバーライドする）
     */
    protected function isbnUniqueRule(): Unique
    {
        return Rule::unique('books', 'isbn');
    }
}
