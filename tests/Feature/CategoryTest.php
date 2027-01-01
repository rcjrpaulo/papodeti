<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    #[Test]
    public function it_is_possible_to_list_categories_with_total()
    {
        Category::factory()->count(2)->create();
        Category::factory()->create(['name' => 'Backend']);

        $this->get('/categories')
            ->assertOk()
            ->assertSee('Total: 3')
            ->assertSee('Backend');
    }

    #[Test]
    public function it_is_possible_to_open_the_create_form()
    {
        $this->get('/categories/create')
            ->assertOk()
            ->assertSee('Criar Categoria');
    }

    #[Test]
    public function it_is_possible_to_create_a_category()
    {
        $this->post('/categories', ['name' => 'Frontend'])
            ->assertRedirect(route('categories.index'))
            ->assertSessionHas('success', 'Categoria criada com sucesso !');

        $this->assertDatabaseHas('categories', ['name' => 'Frontend']);
    }

    #[Test]
    public function it_is_possible_to_view_a_category()
    {
        $category = Category::factory()->create(['name' => 'DevOps']);

        $this->get("/categories/{$category->id}")
            ->assertOk()
            ->assertSee('Detalhes do Categoria')
            ->assertSee('DevOps');
    }

    #[Test]
    public function it_is_possible_to_open_the_category_edit_page()
    {
        $category = Category::factory()->create(['name' => 'Mobile']);

        $this->get("/categories/{$category->id}/edit")
            ->assertOk()
            ->assertSee('Editar Categoria')
            ->assertSee('Mobile');
    }

    #[Test]
    public function it_is_possible_to_update_a_category()
    {
        $category = Category::factory()->create(['name' => 'Before']);

        $this->put("/categories/{$category->id}", ['name' => 'After'])
            ->assertRedirect(route('categories.index'))
            ->assertSessionHas('success', 'Categoria atualizada com sucesso !');

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'After']);
    }

    #[Test]
    public function deleting_a_category_soft_deletes_it()
    {
        $category = Category::factory()->create();

        $this->delete("/categories/{$category->id}")
            ->assertRedirect(route('categories.index'))
            ->assertSessionHas('success', 'Categoria deletada com sucesso !');

        $this->assertSoftDeleted('categories', ['id' => $category->id]);
    }

    #[Test]
    public function it_is_possible_to_see_and_replace_the_category_articles()
    {
        $category = Category::factory()->create(['name' => 'Laravel']);
        [$first, $second] = Article::factory()->count(2)->create();
        $category->articles()->sync([$first->id]);

        $this->get("/category_articles/{$category->id}/edit")
            ->assertOk()
            ->assertSee('Editar Artigos da Categoria Laravel')
            ->assertSee($first->title)
            ->assertSee($second->title);

        $this->put("/category_articles/{$category->id}", ['articles' => [$second->id]])
            ->assertRedirect(route('category_articles.edit', $category->id))
            ->assertSessionHas('success', 'Categoria atualizada com sucesso !');

        $this->assertSame([$second->id], $category->articles()->pluck('articles.id')->all());

        // With no article checked, all of them are removed.
        $this->put("/category_articles/{$category->id}", [])
            ->assertRedirect(route('category_articles.edit', $category->id));

        $this->assertSame(0, $category->articles()->count());
    }

    #[Test]
    public function it_is_not_possible_to_create_a_category_without_a_name()
    {
        $this->from('/categories/create')
            ->post('/categories', ['name' => ''])
            ->assertRedirect('/categories/create')
            ->assertSessionHasErrors('name');

        $this->from('/categories/create')
            ->post('/categories', ['name' => ['a']])
            ->assertRedirect('/categories/create')
            ->assertSessionHasErrors('name');

        $this->assertDatabaseCount('categories', 0);
    }

    #[Test]
    public function validation_errors_show_up_on_the_form()
    {
        $this->followingRedirects()
            ->from('/categories/create')
            ->post('/categories', [])
            ->assertOk()
            ->assertSee('Criar Categoria')
            ->assertSee('The name field is required.');
    }

    #[Test]
    public function it_is_not_possible_to_update_a_category_with_an_empty_name()
    {
        $category = Category::factory()->create(['name' => 'Before']);

        $this->from("/categories/{$category->id}/edit")
            ->put("/categories/{$category->id}", ['name' => ''])
            ->assertRedirect("/categories/{$category->id}/edit")
            ->assertSessionHasErrors('name');

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'Before']);
    }

    #[Test]
    public function a_missing_or_deleted_category_returns_404()
    {
        $deleted = Category::factory()->create();
        $deleted->delete();

        foreach ([99999, $deleted->id] as $id) {
            $this->get("/categories/{$id}")->assertNotFound();
            $this->get("/categories/{$id}/edit")->assertNotFound();
            $this->put("/categories/{$id}", ['name' => 'x'])->assertNotFound();
            $this->delete("/categories/{$id}")->assertNotFound();
            $this->get("/category_articles/{$id}/edit")->assertNotFound();
            $this->put("/category_articles/{$id}", [])->assertNotFound();
        }
    }

    #[Test]
    public function a_deleted_category_disappears_from_the_list()
    {
        $category = Category::factory()->create(['name' => 'Category that leaves']);
        Category::factory()->create(['name' => 'Category that stays']);
        $category->delete();

        $this->get('/categories')
            ->assertOk()
            ->assertSee('Total: 1')
            ->assertSee('Category that stays')
            ->assertDontSee('Category that leaves');
    }

    #[Test]
    public function articles_of_the_category_must_exist_and_come_as_a_list()
    {
        $category = Category::factory()->create();
        $article = Article::factory()->create();
        $category->articles()->sync([$article->id]);

        $this->from("/category_articles/{$category->id}/edit")
            ->put("/category_articles/{$category->id}", ['articles' => [99999]])
            ->assertRedirect("/category_articles/{$category->id}/edit")
            ->assertSessionHasErrors('articles.0');

        $this->from("/category_articles/{$category->id}/edit")
            ->put("/category_articles/{$category->id}", ['articles' => 'not-a-list'])
            ->assertRedirect("/category_articles/{$category->id}/edit")
            ->assertSessionHasErrors('articles');

        $this->assertSame([$article->id], $category->articles()->pluck('articles.id')->all());
    }
}
