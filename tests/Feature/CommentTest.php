<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CommentTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Article $article;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['name' => 'Commenter']);
        $this->article = Article::factory()->create(['title' => 'Commented article']);
        $this->actingAs($this->user);
    }

    #[Test]
    public function it_is_possible_to_list_comments_with_author_article_and_shortened_text()
    {
        Comment::factory()->create(['content' => str_repeat('a', 30).'END-OF-TEXT']);

        $this->get('/comments')
            ->assertOk()
            ->assertSee('Total: 1')
            ->assertSee('Commenter')
            ->assertSee('Commented article')
            ->assertSee(str_repeat('a', 30).'...')
            ->assertDontSee('END-OF-TEXT');
    }

    #[Test]
    public function the_create_form_lists_the_articles()
    {
        $this->get('/comments/create')
            ->assertOk()
            ->assertSee('Criar Comentário')
            ->assertSee('Commented article');
    }

    #[Test]
    public function it_is_possible_to_create_a_comment_and_the_author_is_the_logged_in_user()
    {
        $other = User::factory()->create();

        $this->post('/comments', [
            'content' => 'Very good',
            'article_id' => $this->article->id,
            'user_id' => $other->id,
        ])
            ->assertRedirect(route('comments.index'))
            ->assertSessionHas('success', 'Comentário criado com sucesso !');

        $this->assertDatabaseHas('comments', [
            'content' => 'Very good',
            'article_id' => $this->article->id,
            'user_id' => $this->user->id,
        ]);
    }

    #[Test]
    public function it_is_possible_to_view_a_comment()
    {
        $comment = Comment::factory()->create(['content' => 'Visible comment']);

        $this->get("/comments/{$comment->id}")
            ->assertOk()
            ->assertSee('Detalhes do Comentário')
            ->assertSee('Visible comment')
            ->assertSee('Commenter')
            ->assertSee('Commented article');
    }

    #[Test]
    public function it_is_possible_to_open_the_comment_edit_page()
    {
        $comment = Comment::factory()->create(['content' => 'Comment to edit']);

        $this->get("/comments/{$comment->id}/edit")
            ->assertOk()
            ->assertSee('Editar Comentário')
            ->assertSee('Comment to edit')
            ->assertSee('Commented article');
    }

    #[Test]
    public function it_is_possible_to_update_a_comment()
    {
        $comment = Comment::factory()->create(['content' => 'Before']);
        $otherArticle = Article::factory()->create();

        $this->put("/comments/{$comment->id}", ['content' => 'After', 'article_id' => $otherArticle->id])
            ->assertRedirect(route('comments.index'))
            ->assertSessionHas('success', 'Comentário atualizado com sucesso !');

        $this->assertDatabaseHas('comments', [
            'id' => $comment->id,
            'content' => 'After',
            'article_id' => $otherArticle->id,
        ]);
    }

    #[Test]
    public function it_is_possible_to_delete_a_comment()
    {
        $comment = Comment::factory()->create();

        $this->delete("/comments/{$comment->id}")
            ->assertRedirect(route('comments.index'))
            ->assertSessionHas('success', 'Comentário deletada com sucesso !');

        $this->assertDatabaseMissing('comments', ['id' => $comment->id]);
    }

    #[Test]
    public function it_is_not_possible_to_create_a_comment_without_text_or_article()
    {
        $this->from('/comments/create')
            ->post('/comments', ['content' => '', 'article_id' => $this->article->id])
            ->assertRedirect('/comments/create')
            ->assertSessionHasErrors('content')
            ->assertSessionDoesntHaveErrors('article_id');

        $this->from('/comments/create')
            ->post('/comments', ['content' => 'No article'])
            ->assertRedirect('/comments/create')
            ->assertSessionHasErrors('article_id');

        $this->from('/comments/create')
            ->post('/comments', ['content' => ['a'], 'article_id' => [$this->article->id]])
            ->assertRedirect('/comments/create')
            ->assertSessionHasErrors(['content', 'article_id']);

        $this->assertDatabaseCount('comments', 0);
    }

    #[Test]
    public function it_is_not_possible_to_comment_on_an_article_that_does_not_exist()
    {
        $this->from('/comments/create')
            ->post('/comments', ['content' => 'Hi', 'article_id' => 99999])
            ->assertRedirect('/comments/create')
            ->assertSessionHasErrors('article_id');

        $this->assertDatabaseCount('comments', 0);
    }

    #[Test]
    public function validation_errors_show_up_on_the_form()
    {
        $this->followingRedirects()
            ->from('/comments/create')
            ->post('/comments', [])
            ->assertOk()
            ->assertSee('Criar Comentário')
            ->assertSee('The content field is required.')
            ->assertSee('The article id field is required.');
    }

    #[Test]
    public function it_is_not_possible_to_update_a_comment_with_invalid_data()
    {
        $comment = Comment::factory()->create(['content' => 'Before']);

        $this->from("/comments/{$comment->id}/edit")
            ->put("/comments/{$comment->id}", ['content' => '', 'article_id' => 99999, 'user_id' => 99999])
            ->assertRedirect("/comments/{$comment->id}/edit")
            ->assertSessionHasErrors(['content', 'article_id', 'user_id']);

        $this->assertDatabaseHas('comments', [
            'id' => $comment->id,
            'content' => 'Before',
            'article_id' => $this->article->id,
            'user_id' => $this->user->id,
        ]);
    }

    #[Test]
    public function updating_only_the_text_keeps_article_and_author()
    {
        $comment = Comment::factory()->create(['content' => 'Before']);

        $this->put("/comments/{$comment->id}", ['content' => 'Only the text'])
            ->assertRedirect(route('comments.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('comments', [
            'id' => $comment->id,
            'content' => 'Only the text',
            'article_id' => $this->article->id,
            'user_id' => $this->user->id,
        ]);
    }

    #[Test]
    public function updating_a_comment_accepts_another_author()
    {
        $comment = Comment::factory()->create();
        $other = User::factory()->create();

        $this->put("/comments/{$comment->id}", ['user_id' => $other->id])
            ->assertRedirect(route('comments.index'));

        $this->assertSame($other->id, $comment->fresh()->user_id);
    }

    #[Test]
    public function a_comment_that_does_not_exist_returns_404()
    {
        $this->get('/comments/99999')->assertNotFound();
        $this->get('/comments/99999/edit')->assertNotFound();
        $this->put('/comments/99999', ['content' => 'x'])->assertNotFound();
        $this->delete('/comments/99999')->assertNotFound();
        $this->get('/comments/abc')->assertNotFound();
    }

    #[Test]
    public function a_comment_with_a_deleted_author_or_article_stays_in_the_list_with_blank_fields()
    {
        $author = User::factory()->create(['name' => 'Author who left']);
        $article = Article::factory()->create(['title' => 'Article that left']);
        $comment = Comment::factory()->create([
            'content' => 'Comment that stays',
            'user_id' => $author->id,
            'article_id' => $article->id,
        ]);
        $author->delete();
        $article->delete();

        $this->get('/comments')
            ->assertOk()
            ->assertSee('Total: 1')
            ->assertSee('Comment that stays')
            ->assertDontSee('Author who left')
            ->assertDontSee('Article that left');

        $this->get("/comments/{$comment->id}")
            ->assertOk()
            ->assertSee('Comment that stays')
            ->assertDontSee('Author who left')
            ->assertDontSee('Article that left');

        $this->get("/comments/{$comment->id}/edit")
            ->assertOk()
            ->assertSee('Comment that stays')
            ->assertDontSee('Article that left');
    }
}
