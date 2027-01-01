<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Article;
use App\Models\Category;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ArticleTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    #[Test]
    public function an_article_belongs_to_a_user()
    {
        $article = Article::factory()->create();

        $this->assertTrue($article->user->is($this->user));
    }

    #[Test]
    public function an_article_has_many_categories_through_the_article_category_table()
    {
        $article = Article::factory()->create();
        $categories = Category::factory()->count(2)->create();
        Category::factory()->create();

        $article->categories()->sync($categories->pluck('id'));

        $this->assertEqualsCanonicalizing($categories->pluck('id')->all(), $article->categories->pluck('id')->all());
        $this->assertDatabaseCount('article_category', 2);
        $this->assertDatabaseHas('article_category', [
            'article_id' => $article->id,
            'category_id' => $categories[0]->id,
        ]);
    }

    #[Test]
    public function an_article_has_many_comments()
    {
        $article = Article::factory()->create();
        $other = Article::factory()->create();
        $mine = Comment::factory()->count(2)->create(['article_id' => $article->id]);
        Comment::factory()->create(['article_id' => $other->id]);

        $this->assertEqualsCanonicalizing($mine->pluck('id')->all(), $article->comments->pluck('id')->all());
    }

    #[Test]
    public function uppercase_title_returns_the_title_in_upper_case()
    {
        $article = Article::factory()->create(['title' => 'Olá, programação']);

        $this->assertSame('OLÁ, PROGRAMAÇÃO', $article->uppercase_title);
        $this->assertSame('Olá, programação', $article->title);
    }

    #[Test]
    public function deleting_an_article_is_a_soft_delete_and_keeps_the_comments()
    {
        $article = Article::factory()->create();
        $comment = Comment::factory()->create(['article_id' => $article->id]);

        $article->delete();

        $this->assertNull(Article::find($article->id));
        $this->assertSoftDeleted('articles', ['id' => $article->id]);
        $this->assertDatabaseHas('comments', ['id' => $comment->id]);
        $this->assertNull($comment->fresh()->article);
    }

    #[Test]
    public function only_title_content_and_author_can_be_mass_assigned()
    {
        $article = Article::create([
            'title' => 'Title',
            'content' => 'Content',
            'user_id' => $this->user->id,
            'deleted_at' => now(),
        ]);

        $this->assertNull($article->fresh()->deleted_at);
    }
}
