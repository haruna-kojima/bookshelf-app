<?php

namespace Tests\Unit\Models;

use App\Models\Book;
use App\Models\Genre;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GenreTest extends TestCase
{
    use RefreshDatabase;

    public function test_ジャンルは複数の書籍を持てる(): void
    {
        $genre = Genre::factory()->create();
        $books = Book::factory()->count(2)->hasAttached($genre)->create();

        $this->assertEqualsCanonicalizing($books->pluck('id')->all(), $genre->books->pluck('id')->all());
    }

    public function test_delete_if_no_booksは書籍が紐付いていなければ削除する(): void
    {
        $genre = Genre::factory()->create();

        $this->assertTrue($genre->deleteIfNoBooks());
        $this->assertModelMissing($genre);
    }

    public function test_delete_if_no_booksは書籍が紐付いていれば削除しない(): void
    {
        $genre = Genre::factory()->create();
        Book::factory()->hasAttached($genre)->create();

        $this->assertFalse($genre->deleteIfNoBooks());
        $this->assertModelExists($genre);
    }
}
