<?php

namespace App\Services;

use App\Models\Book;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * 書籍の登録・更新
 *
 * books への保存と book_genre（ジャンル紐付け）への保存を1つのトランザクションで行い、
 * 途中で失敗した場合は両方を取り消す。
 */
class BookService
{
    /**
     * 書籍を登録し、ジャンルを紐付ける
     *
     * @param  array<string, mixed>  $validated  バリデーション済みの入力（genres を含む）
     */
    public function create(User $registrant, array $validated): Book
    {
        return DB::transaction(function () use ($registrant, $validated) {
            $book = $registrant->books()->create(Arr::except($validated, 'genres'));
            $book->genres()->sync($validated['genres']);

            return $book;
        });
    }

    /**
     * 書籍を更新し、ジャンルの紐付けを入れ替える
     *
     * @param  array<string, mixed>  $validated  バリデーション済みの入力（genres を含む）
     */
    public function update(Book $book, array $validated): Book
    {
        return DB::transaction(function () use ($book, $validated) {
            $book->update(Arr::except($validated, 'genres'));
            $book->genres()->sync($validated['genres']);

            return $book;
        });
    }
}
