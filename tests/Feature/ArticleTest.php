<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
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

        $this->user = User::factory()->create(['name' => 'Test Author']);
        $this->actingAs($this->user);
    }

    #[Test]
    public function it_is_possible_to_list_articles_with_total_and_author()
    {
        Article::factory()->count(3)->create();
        Article::factory()->create(['title' => 'Test article']);

        $this->get('/articles')
            ->assertOk()
            ->assertSee('Total: 4')
            ->assertSee('Test article')
            ->assertSee('Test Author');
    }

    #[Test]
    public function it_is_possible_to_open_the_create_form()
    {
        $this->get('/articles/create')
            ->assertOk()
            ->assertSee('Criar Artigo');
    }

    #[Test]
    public function it_is_possible_to_create_an_article_and_the_author_is_the_logged_in_user()
    {
        $other = User::factory()->create();

        $this->post('/articles', [
            'title' => 'My article',
            'content' => 'Article content',
            'user_id' => $other->id,
        ])
            ->assertRedirect(route('articles.index'))
            ->assertSessionHas('success', 'Artigo criado com sucesso !');

        $this->assertDatabaseHas('articles', [
            'title' => 'My article',
            'content' => 'Article content',
            'user_id' => $this->user->id,
        ]);
    }

    #[Test]
    public function it_is_possible_to_view_an_article()
    {
        $article = Article::factory()->create([
            'title' => 'Visible title',
            'content' => 'Visible content',
        ]);

        $this->get("/articles/{$article->id}")
            ->assertOk()
            ->assertSee('Detalhes do Artigo')
            ->assertSee('Visible title')
            ->assertSee('Visible content');
    }

    #[Test]
    public function it_is_possible_to_open_the_article_edit_page()
    {
        $article = Article::factory()->create(['title' => 'Title to edit']);

        $this->get("/articles/{$article->id}/edit")
            ->assertOk()
            ->assertSee('Editar Artigo')
            ->assertSee('Title to edit');
    }

    #[Test]
    public function it_is_possible_to_update_an_article()
    {
        $article = Article::factory()->create(['title' => 'Before', 'content' => 'Before']);

        $this->put("/articles/{$article->id}", ['title' => 'After', 'content' => 'New content'])
            ->assertRedirect(route('articles.index'))
            ->assertSessionHas('success', 'Artigo atualizado com sucesso !');

        $this->assertDatabaseHas('articles', [
            'id' => $article->id,
            'title' => 'After',
            'content' => 'New content',
            'user_id' => $this->user->id,
        ]);
    }

    #[Test]
    public function deleting_an_article_soft_deletes_it()
    {
        $article = Article::factory()->create();

        $this->delete("/articles/{$article->id}")
            ->assertRedirect(route('articles.index'))
            ->assertSessionHas('success', 'Artigo deletado com sucesso !');

        $this->assertSoftDeleted('articles', ['id' => $article->id]);

        $this->get('/articles')->assertOk()->assertSee('Total: 0');
    }

    #[Test]
    public function it_is_possible_to_see_and_replace_the_article_categories()
    {
        $article = Article::factory()->create(['title' => 'Article with categories']);
        [$php, $laravel, $vue] = Category::factory()->count(3)->create();
        $article->categories()->sync([$php->id]);

        $this->get("/article_categories/{$article->id}/edit")
            ->assertOk()
            ->assertSee('Editar Categorias do Artigo Article with categories')
            ->assertSee($php->name)
            ->assertSee($laravel->name)
            ->assertSee($vue->name);

        $this->put("/article_categories/{$article->id}", ['categories' => [$laravel->id, $vue->id]])
            ->assertRedirect(route('article_categories.edit', $article->id))
            ->assertSessionHas('success', 'Artigo atualizado com sucesso !');

        $this->assertEqualsCanonicalizing(
            [$laravel->id, $vue->id],
            $article->categories()->pluck('categories.id')->all()
        );

        // With no category checked, all of them are removed.
        $this->put("/article_categories/{$article->id}", [])
            ->assertRedirect(route('article_categories.edit', $article->id));

        $this->assertSame(0, $article->categories()->count());
    }

    #[Test]
    public function details_and_edit_show_the_author_name_and_not_the_title()
    {
        $article = Article::factory()->create(['title' => 'Unique article title']);

        $this->get("/articles/{$article->id}")
            ->assertOk()
            ->assertSee('id="author" name="author" value="Test Author"', false);

        $this->get("/articles/{$article->id}/edit")
            ->assertOk()
            ->assertSee('id="author" name="author" value="Test Author"', false);
    }

    #[Test]
    public function an_article_by_a_deleted_author_stays_in_the_list_without_an_author_name()
    {
        $author = User::factory()->create(['name' => 'Deleted Author']);
        $article = Article::factory()->create(['title' => 'Orphan article', 'user_id' => $author->id]);
        $author->delete();

        $this->get('/articles')
            ->assertOk()
            ->assertSee('Orphan article')
            ->assertDontSee('Deleted Author');

        $this->get("/articles/{$article->id}")
            ->assertOk()
            ->assertSee('id="author" name="author" value=""', false);
    }

    #[Test]
    public function it_is_not_possible_to_create_an_article_without_title_or_content()
    {
        $this->from('/articles/create')
            ->post('/articles', ['title' => '', 'content' => '   '])
            ->assertRedirect('/articles/create')
            ->assertSessionHasErrors(['title', 'content']);

        $this->from('/articles/create')
            ->post('/articles', [])
            ->assertRedirect('/articles/create')
            ->assertSessionHasErrors(['title', 'content']);

        $this->assertDatabaseCount('articles', 0);
    }

    #[Test]
    public function title_and_content_must_be_text()
    {
        $this->from('/articles/create')
            ->post('/articles', ['title' => ['a'], 'content' => ['b']])
            ->assertRedirect('/articles/create')
            ->assertSessionHasErrors(['title', 'content']);

        $this->assertDatabaseCount('articles', 0);
    }

    #[Test]
    public function validation_errors_show_up_on_the_form()
    {
        $this->followingRedirects()
            ->from('/articles/create')
            ->post('/articles', ['title' => '', 'content' => ''])
            ->assertOk()
            ->assertSee('Criar Artigo')
            ->assertSee('The title field is required.')
            ->assertSee('The content field is required.');
    }

    #[Test]
    public function it_is_not_possible_to_update_an_article_with_an_empty_field()
    {
        $article = Article::factory()->create(['title' => 'Before', 'content' => 'Content before']);

        $this->from("/articles/{$article->id}/edit")
            ->put("/articles/{$article->id}", ['title' => '', 'content' => ''])
            ->assertRedirect("/articles/{$article->id}/edit")
            ->assertSessionHasErrors(['title', 'content']);

        $this->assertDatabaseHas('articles', [
            'id' => $article->id,
            'title' => 'Before',
            'content' => 'Content before',
        ]);
    }

    #[Test]
    public function updating_a_single_field_keeps_the_others()
    {
        $article = Article::factory()->create(['title' => 'Before', 'content' => 'Content before']);

        $this->put("/articles/{$article->id}", ['title' => 'Only the title'])
            ->assertRedirect(route('articles.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('articles', [
            'id' => $article->id,
            'title' => 'Only the title',
            'content' => 'Content before',
            'user_id' => $this->user->id,
        ]);
    }

    #[Test]
    public function updating_an_article_accepts_another_author_as_long_as_the_user_exists()
    {
        $article = Article::factory()->create();
        $other = User::factory()->create();

        $this->from("/articles/{$article->id}/edit")
            ->put("/articles/{$article->id}", ['user_id' => 99999])
            ->assertRedirect("/articles/{$article->id}/edit")
            ->assertSessionHasErrors('user_id');

        $this->assertSame($this->user->id, $article->fresh()->user_id);

        $this->put("/articles/{$article->id}", ['user_id' => $other->id])
            ->assertRedirect(route('articles.index'));

        $this->assertSame($other->id, $article->fresh()->user_id);
    }

    #[Test]
    public function a_missing_or_deleted_article_returns_404()
    {
        $deleted = Article::factory()->create();
        $deleted->delete();

        foreach ([99999, $deleted->id] as $id) {
            $this->get("/articles/{$id}")->assertNotFound();
            $this->get("/articles/{$id}/edit")->assertNotFound();
            $this->put("/articles/{$id}", ['title' => 'x'])->assertNotFound();
            $this->delete("/articles/{$id}")->assertNotFound();
            $this->get("/article_categories/{$id}/edit")->assertNotFound();
            $this->put("/article_categories/{$id}", [])->assertNotFound();
        }
    }

    #[Test]
    public function categories_of_the_article_must_exist_and_come_as_a_list()
    {
        $article = Article::factory()->create();
        $category = Category::factory()->create();
        $article->categories()->sync([$category->id]);

        $this->from("/article_categories/{$article->id}/edit")
            ->put("/article_categories/{$article->id}", ['categories' => [99999]])
            ->assertRedirect("/article_categories/{$article->id}/edit")
            ->assertSessionHasErrors('categories.0');

        $this->from("/article_categories/{$article->id}/edit")
            ->put("/article_categories/{$article->id}", ['categories' => 'not-a-list'])
            ->assertRedirect("/article_categories/{$article->id}/edit")
            ->assertSessionHasErrors('categories');

        $this->assertSame([$category->id], $article->categories()->pluck('categories.id')->all());
    }

    #[Test]
    public function a_deleted_category_does_not_appear_in_the_article_categories()
    {
        $article = Article::factory()->create();
        [$kept, $removed] = Category::factory()->count(2)->create();
        $article->categories()->sync([$kept->id, $removed->id]);
        $removed->delete();

        $this->get("/article_categories/{$article->id}/edit")
            ->assertOk()
            ->assertSee($kept->name)
            ->assertDontSee('value="'.$removed->id.'"', false);

        $this->assertSame([$kept->id], $article->categories()->pluck('categories.id')->all());
    }
}
