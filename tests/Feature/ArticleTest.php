<?php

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

        $this->user = User::factory()->create(['name' => 'Autor Teste']);
        $this->actingAs($this->user);
    }

    #[Test]
    public function deve_ser_possivel_listar_artigos_com_total_e_autor()
    {
        Article::factory()->count(3)->create();
        Article::factory()->create(['title' => 'Artigo de teste']);

        $this->get('/articles')
            ->assertOk()
            ->assertSee('Total: 4')
            ->assertSee('Artigo de teste')
            ->assertSee('Autor Teste');
    }

    #[Test]
    public function deve_ser_possivel_abrir_o_formulario_de_criacao()
    {
        $this->get('/articles/create')
            ->assertOk()
            ->assertSee('Criar Artigo');
    }

    #[Test]
    public function deve_ser_possivel_criar_artigo_e_o_autor_e_o_usuario_logado()
    {
        $outro = User::factory()->create();

        $this->post('/articles', [
            'title' => 'Meu artigo',
            'content' => 'Conteudo do artigo',
            'user_id' => $outro->id,
        ])
            ->assertRedirect(route('articles.index'))
            ->assertSessionHas('success', 'Artigo criado com sucesso !');

        $this->assertDatabaseHas('articles', [
            'title' => 'Meu artigo',
            'content' => 'Conteudo do artigo',
            'user_id' => $this->user->id,
        ]);
    }

    #[Test]
    public function deve_ser_possivel_visualizar_artigo()
    {
        $article = Article::factory()->create([
            'title' => 'Titulo visivel',
            'content' => 'Conteudo visivel',
        ]);

        $this->get("/articles/{$article->id}")
            ->assertOk()
            ->assertSee('Detalhes do Artigo')
            ->assertSee('Titulo visivel')
            ->assertSee('Conteudo visivel');
    }

    #[Test]
    public function deve_ser_possivel_abrir_a_edicao_do_artigo()
    {
        $article = Article::factory()->create(['title' => 'Titulo para editar']);

        $this->get("/articles/{$article->id}/edit")
            ->assertOk()
            ->assertSee('Editar Artigo')
            ->assertSee('Titulo para editar');
    }

    #[Test]
    public function deve_ser_possivel_atualizar_artigo()
    {
        $article = Article::factory()->create(['title' => 'Antes', 'content' => 'Antes']);

        $this->put("/articles/{$article->id}", ['title' => 'Depois', 'content' => 'Novo conteudo'])
            ->assertRedirect(route('articles.index'))
            ->assertSessionHas('success', 'Artigo atualizado com sucesso !');

        $this->assertDatabaseHas('articles', [
            'id' => $article->id,
            'title' => 'Depois',
            'content' => 'Novo conteudo',
            'user_id' => $this->user->id,
        ]);
    }

    #[Test]
    public function apagar_artigo_faz_exclusao_logica()
    {
        $article = Article::factory()->create();

        $this->delete("/articles/{$article->id}")
            ->assertRedirect(route('articles.index'))
            ->assertSessionHas('success', 'Artigo deletado com sucesso !');

        $this->assertSoftDeleted('articles', ['id' => $article->id]);

        $this->get('/articles')->assertOk()->assertSee('Total: 0');
    }

    #[Test]
    public function deve_ser_possivel_ver_e_trocar_as_categorias_do_artigo()
    {
        $article = Article::factory()->create(['title' => 'Artigo com categorias']);
        [$php, $laravel, $vue] = Category::factory()->count(3)->create();
        $article->categories()->sync([$php->id]);

        $this->get("/article_categories/{$article->id}/edit")
            ->assertOk()
            ->assertSee('Editar Categorias do Artigo Artigo com categorias')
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

        // Sem nenhuma categoria marcada, todas são removidas.
        $this->put("/article_categories/{$article->id}", [])
            ->assertRedirect(route('article_categories.edit', $article->id));

        $this->assertSame(0, $article->categories()->count());
    }
}
