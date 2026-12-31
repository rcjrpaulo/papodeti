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
    public function deve_ser_possivel_listar_categorias_com_total()
    {
        Category::factory()->count(2)->create();
        Category::factory()->create(['name' => 'Backend']);

        $this->get('/categories')
            ->assertOk()
            ->assertSee('Total: 3')
            ->assertSee('Backend');
    }

    #[Test]
    public function deve_ser_possivel_abrir_o_formulario_de_criacao()
    {
        $this->get('/categories/create')
            ->assertOk()
            ->assertSee('Criar Categoria');
    }

    #[Test]
    public function deve_ser_possivel_criar_categoria()
    {
        $this->post('/categories', ['name' => 'Frontend'])
            ->assertRedirect(route('categories.index'))
            ->assertSessionHas('success', 'Categoria criada com sucesso !');

        $this->assertDatabaseHas('categories', ['name' => 'Frontend']);
    }

    #[Test]
    public function deve_ser_possivel_visualizar_categoria()
    {
        $category = Category::factory()->create(['name' => 'DevOps']);

        $this->get("/categories/{$category->id}")
            ->assertOk()
            ->assertSee('Detalhes do Categoria')
            ->assertSee('DevOps');
    }

    #[Test]
    public function deve_ser_possivel_abrir_a_edicao_da_categoria()
    {
        $category = Category::factory()->create(['name' => 'Mobile']);

        $this->get("/categories/{$category->id}/edit")
            ->assertOk()
            ->assertSee('Editar Categoria')
            ->assertSee('Mobile');
    }

    #[Test]
    public function deve_ser_possivel_atualizar_categoria()
    {
        $category = Category::factory()->create(['name' => 'Antes']);

        $this->put("/categories/{$category->id}", ['name' => 'Depois'])
            ->assertRedirect(route('categories.index'))
            ->assertSessionHas('success', 'Categoria atualizada com sucesso !');

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'Depois']);
    }

    #[Test]
    public function apagar_categoria_faz_exclusao_logica()
    {
        $category = Category::factory()->create();

        $this->delete("/categories/{$category->id}")
            ->assertRedirect(route('categories.index'))
            ->assertSessionHas('success', 'Categoria deletada com sucesso !');

        $this->assertSoftDeleted('categories', ['id' => $category->id]);
    }

    #[Test]
    public function deve_ser_possivel_ver_e_trocar_os_artigos_da_categoria()
    {
        $category = Category::factory()->create(['name' => 'Laravel']);
        [$primeiro, $segundo] = Article::factory()->count(2)->create();
        $category->articles()->sync([$primeiro->id]);

        $this->get("/category_articles/{$category->id}/edit")
            ->assertOk()
            ->assertSee('Editar Artigos da Categoria Laravel')
            ->assertSee($primeiro->title)
            ->assertSee($segundo->title);

        $this->put("/category_articles/{$category->id}", ['articles' => [$segundo->id]])
            ->assertRedirect(route('category_articles.edit', $category->id))
            ->assertSessionHas('success', 'Categoria atualizada com sucesso !');

        $this->assertSame([$segundo->id], $category->articles()->pluck('articles.id')->all());

        // Sem nenhum artigo marcado, todos são removidos.
        $this->put("/category_articles/{$category->id}", [])
            ->assertRedirect(route('category_articles.edit', $category->id));

        $this->assertSame(0, $category->articles()->count());
    }

    #[Test]
    public function nao_deve_ser_possivel_criar_categoria_sem_nome()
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
    public function erros_de_validacao_aparecem_no_formulario()
    {
        $this->followingRedirects()
            ->from('/categories/create')
            ->post('/categories', [])
            ->assertOk()
            ->assertSee('Criar Categoria')
            ->assertSee('The name field is required.');
    }

    #[Test]
    public function nao_deve_ser_possivel_atualizar_categoria_com_nome_vazio()
    {
        $category = Category::factory()->create(['name' => 'Antes']);

        $this->from("/categories/{$category->id}/edit")
            ->put("/categories/{$category->id}", ['name' => ''])
            ->assertRedirect("/categories/{$category->id}/edit")
            ->assertSessionHasErrors('name');

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'Antes']);
    }

    #[Test]
    public function categoria_inexistente_ou_apagada_retorna_404()
    {
        $apagada = Category::factory()->create();
        $apagada->delete();

        foreach ([99999, $apagada->id] as $id) {
            $this->get("/categories/{$id}")->assertNotFound();
            $this->get("/categories/{$id}/edit")->assertNotFound();
            $this->put("/categories/{$id}", ['name' => 'x'])->assertNotFound();
            $this->delete("/categories/{$id}")->assertNotFound();
            $this->get("/category_articles/{$id}/edit")->assertNotFound();
            $this->put("/category_articles/{$id}", [])->assertNotFound();
        }
    }

    #[Test]
    public function categoria_apagada_some_da_lista()
    {
        $category = Category::factory()->create(['name' => 'Categoria que sai']);
        Category::factory()->create(['name' => 'Categoria que fica']);
        $category->delete();

        $this->get('/categories')
            ->assertOk()
            ->assertSee('Total: 1')
            ->assertSee('Categoria que fica')
            ->assertDontSee('Categoria que sai');
    }

    #[Test]
    public function artigos_da_categoria_precisam_existir_e_vir_em_lista()
    {
        $category = Category::factory()->create();
        $article = Article::factory()->create();
        $category->articles()->sync([$article->id]);

        $this->from("/category_articles/{$category->id}/edit")
            ->put("/category_articles/{$category->id}", ['articles' => [99999]])
            ->assertRedirect("/category_articles/{$category->id}/edit")
            ->assertSessionHasErrors('articles.0');

        $this->from("/category_articles/{$category->id}/edit")
            ->put("/category_articles/{$category->id}", ['articles' => 'nao-e-lista'])
            ->assertRedirect("/category_articles/{$category->id}/edit")
            ->assertSessionHasErrors('articles');

        $this->assertSame([$article->id], $category->articles()->pluck('articles.id')->all());
    }
}
