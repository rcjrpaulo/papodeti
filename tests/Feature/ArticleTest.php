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

    #[Test]
    public function detalhes_e_edicao_mostram_o_nome_do_autor_e_nao_o_titulo()
    {
        $article = Article::factory()->create(['title' => 'Titulo unico do artigo']);

        $this->get("/articles/{$article->id}")
            ->assertOk()
            ->assertSee('id="author" name="author" value="Autor Teste"', false);

        $this->get("/articles/{$article->id}/edit")
            ->assertOk()
            ->assertSee('id="author" name="author" value="Autor Teste"', false);
    }

    #[Test]
    public function artigo_de_autor_apagado_continua_na_lista_sem_nome_de_autor()
    {
        $autor = User::factory()->create(['name' => 'Autor Apagado']);
        $article = Article::factory()->create(['title' => 'Artigo orfao', 'user_id' => $autor->id]);
        $autor->delete();

        $this->get('/articles')
            ->assertOk()
            ->assertSee('Artigo orfao')
            ->assertDontSee('Autor Apagado');

        $this->get("/articles/{$article->id}")
            ->assertOk()
            ->assertSee('id="author" name="author" value=""', false);
    }

    #[Test]
    public function nao_deve_ser_possivel_criar_artigo_sem_titulo_ou_sem_conteudo()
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
    public function titulo_e_conteudo_precisam_ser_texto()
    {
        $this->from('/articles/create')
            ->post('/articles', ['title' => ['a'], 'content' => ['b']])
            ->assertRedirect('/articles/create')
            ->assertSessionHasErrors(['title', 'content']);

        $this->assertDatabaseCount('articles', 0);
    }

    #[Test]
    public function erros_de_validacao_aparecem_no_formulario()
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
    public function nao_deve_ser_possivel_atualizar_artigo_com_campo_vazio()
    {
        $article = Article::factory()->create(['title' => 'Antes', 'content' => 'Conteudo antes']);

        $this->from("/articles/{$article->id}/edit")
            ->put("/articles/{$article->id}", ['title' => '', 'content' => ''])
            ->assertRedirect("/articles/{$article->id}/edit")
            ->assertSessionHasErrors(['title', 'content']);

        $this->assertDatabaseHas('articles', [
            'id' => $article->id,
            'title' => 'Antes',
            'content' => 'Conteudo antes',
        ]);
    }

    #[Test]
    public function atualizar_so_um_campo_mantem_os_outros()
    {
        $article = Article::factory()->create(['title' => 'Antes', 'content' => 'Conteudo antes']);

        $this->put("/articles/{$article->id}", ['title' => 'So o titulo'])
            ->assertRedirect(route('articles.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('articles', [
            'id' => $article->id,
            'title' => 'So o titulo',
            'content' => 'Conteudo antes',
            'user_id' => $this->user->id,
        ]);
    }

    #[Test]
    public function atualizar_artigo_aceita_trocar_o_autor_desde_que_o_usuario_exista()
    {
        $article = Article::factory()->create();
        $outro = User::factory()->create();

        $this->from("/articles/{$article->id}/edit")
            ->put("/articles/{$article->id}", ['user_id' => 99999])
            ->assertRedirect("/articles/{$article->id}/edit")
            ->assertSessionHasErrors('user_id');

        $this->assertSame($this->user->id, $article->fresh()->user_id);

        $this->put("/articles/{$article->id}", ['user_id' => $outro->id])
            ->assertRedirect(route('articles.index'));

        $this->assertSame($outro->id, $article->fresh()->user_id);
    }

    #[Test]
    public function artigo_inexistente_ou_apagado_retorna_404()
    {
        $apagado = Article::factory()->create();
        $apagado->delete();

        foreach ([99999, $apagado->id] as $id) {
            $this->get("/articles/{$id}")->assertNotFound();
            $this->get("/articles/{$id}/edit")->assertNotFound();
            $this->put("/articles/{$id}", ['title' => 'x'])->assertNotFound();
            $this->delete("/articles/{$id}")->assertNotFound();
            $this->get("/article_categories/{$id}/edit")->assertNotFound();
            $this->put("/article_categories/{$id}", [])->assertNotFound();
        }
    }

    #[Test]
    public function categorias_do_artigo_precisam_existir_e_vir_em_lista()
    {
        $article = Article::factory()->create();
        $category = Category::factory()->create();
        $article->categories()->sync([$category->id]);

        $this->from("/article_categories/{$article->id}/edit")
            ->put("/article_categories/{$article->id}", ['categories' => [99999]])
            ->assertRedirect("/article_categories/{$article->id}/edit")
            ->assertSessionHasErrors('categories.0');

        $this->from("/article_categories/{$article->id}/edit")
            ->put("/article_categories/{$article->id}", ['categories' => 'nao-e-lista'])
            ->assertRedirect("/article_categories/{$article->id}/edit")
            ->assertSessionHasErrors('categories');

        $this->assertSame([$category->id], $article->categories()->pluck('categories.id')->all());
    }

    #[Test]
    public function categoria_apagada_nao_aparece_nas_categorias_do_artigo()
    {
        $article = Article::factory()->create();
        [$fica, $sai] = Category::factory()->count(2)->create();
        $article->categories()->sync([$fica->id, $sai->id]);
        $sai->delete();

        $this->get("/article_categories/{$article->id}/edit")
            ->assertOk()
            ->assertSee($fica->name)
            ->assertDontSee('value="'.$sai->id.'"', false);

        $this->assertSame([$fica->id], $article->categories()->pluck('categories.id')->all());
    }
}
