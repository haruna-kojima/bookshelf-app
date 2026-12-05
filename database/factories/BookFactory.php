<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * 書籍のテストデータ
 *
 * ジャンルは自動で紐付けない。必要なテストで hasAttached() や genres()->attach() を使って明示する。
 *
 * @extends Factory<Book>
 */
class BookFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(3),
            'author' => fake()->name(),
            'isbn' => fake()->unique()->isbn13(),
            'published_date' => fake()->date('Y-m-d', 'now'),
            'description' => fake()->paragraph(),
            'image_url' => null,
        ];
    }
}
