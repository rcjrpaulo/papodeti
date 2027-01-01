<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Article;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CommentTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function a_comment_belongs_to_a_user_and_to_an_article()
    {
        $user = User::factory()->create();
        $article = Article::factory()->create();
        $comment = Comment::factory()->create();

        $this->assertTrue($comment->user->is($user));
        $this->assertTrue($comment->article->is($article));
    }

    #[Test]
    public function user_admin_returns_the_author_only_when_they_are_admin()
    {
        $admin = User::factory()->create(['is_admin' => true]);
        Article::factory()->create();
        $comment = Comment::factory()->create(['user_id' => $admin->id]);

        $this->assertTrue($comment->userAdmin->is($admin));
        $this->assertNull($comment->userNotAdmin);
    }

    #[Test]
    public function user_not_admin_returns_the_author_only_when_they_are_not_admin()
    {
        $regular = User::factory()->create(['is_admin' => false]);
        Article::factory()->create();
        $comment = Comment::factory()->create(['user_id' => $regular->id]);

        $this->assertTrue($comment->userNotAdmin->is($regular));
        $this->assertNull($comment->userAdmin);
    }

    #[Test]
    public function deleting_a_comment_really_removes_the_record()
    {
        User::factory()->create();
        Article::factory()->create();
        $comment = Comment::factory()->create();

        $comment->delete();

        $this->assertDatabaseMissing('comments', ['id' => $comment->id]);
    }
}
