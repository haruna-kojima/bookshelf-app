<?php

namespace Tests\Unit\Policies;

use App\Models\Book;
use App\Models\User;
use App\Policies\BookPolicy;
use Tests\TestCase;

class BookPolicyTest extends TestCase
{
    private BookPolicy $policy;

    private User $owner;

    private User $otherUser;

    private Book $book;

    protected function setUp(): void
    {
        parent::setUp();

        $this->policy = new BookPolicy;
        $this->owner = (new User)->forceFill(['id' => 1]);
        $this->otherUser = (new User)->forceFill(['id' => 2]);
        $this->book = (new Book)->forceFill(['user_id' => 1]);
    }

    public function test_登録した本人は書籍を更新できる(): void
    {
        $this->assertTrue($this->policy->update($this->owner, $this->book));
    }

    public function test_他人は書籍を更新できない(): void
    {
        $this->assertFalse($this->policy->update($this->otherUser, $this->book));
    }

    public function test_登録した本人は書籍を削除できる(): void
    {
        $this->assertTrue($this->policy->delete($this->owner, $this->book));
    }

    public function test_他人は書籍を削除できない(): void
    {
        $this->assertFalse($this->policy->delete($this->otherUser, $this->book));
    }
}
