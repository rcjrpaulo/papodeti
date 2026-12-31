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

        $this->user = User::factory()->create(['name' => 'Comentarista']);
        $this->article = Article::factory()->create(['title' => 'Artigo comentado']);
        $this->actingAs($this->user);
    }

    #[Test]
    public function deve_ser_possivel_listar_comentarios_com_autor_artigo_e_texto_resumido()
    {
        Comment::factory()->create(['content' => str_repeat('a', 30).'FIM-DO-TEXTO']);

        $this->get('/comments')
            ->assertOk()
            ->assertSee('Total: 1')
            ->assertSee('Comentarista')
            ->assertSee('Artigo comentado')
            ->assertSee(str_repeat('a', 30).'...')
            ->assertDontSee('FIM-DO-TEXTO');
    }

    #[Test]
    public function formulario_de_criacao_lista_os_artigos()
    {
        $this->get('/comments/create')
            ->assertOk()
            ->assertSee('Criar Comentário')
            ->assertSee('Artigo comentado');
    }

    #[Test]
    public function deve_ser_possivel_criar_comentario_e_o_autor_e_o_usuario_logado()
    {
        $outro = User::factory()->create();

        $this->post('/comments', [
            'content' => 'Muito bom',
            'article_id' => $this->article->id,
            'user_id' => $outro->id,
        ])
            ->assertRedirect(route('comments.index'))
            ->assertSessionHas('success', 'Comentário criado com sucesso !');

        $this->assertDatabaseHas('comments', [
            'content' => 'Muito bom',
            'article_id' => $this->article->id,
            'user_id' => $this->user->id,
        ]);
    }

    #[Test]
    public function deve_ser_possivel_visualizar_comentario()
    {
        $comment = Comment::factory()->create(['content' => 'Comentario visivel']);

        $this->get("/comments/{$comment->id}")
            ->assertOk()
            ->assertSee('Detalhes do Comentário')
            ->assertSee('Comentario visivel')
            ->assertSee('Comentarista')
            ->assertSee('Artigo comentado');
    }

    #[Test]
    public function deve_ser_possivel_abrir_a_edicao_do_comentario()
    {
        $comment = Comment::factory()->create(['content' => 'Comentario para editar']);

        $this->get("/comments/{$comment->id}/edit")
            ->assertOk()
            ->assertSee('Editar Comentário')
            ->assertSee('Comentario para editar')
            ->assertSee('Artigo comentado');
    }

    #[Test]
    public function deve_ser_possivel_atualizar_comentario()
    {
        $comment = Comment::factory()->create(['content' => 'Antes']);
        $outroArtigo = Article::factory()->create();

        $this->put("/comments/{$comment->id}", ['content' => 'Depois', 'article_id' => $outroArtigo->id])
            ->assertRedirect(route('comments.index'))
            ->assertSessionHas('success', 'Comentário atualizado com sucesso !');

        $this->assertDatabaseHas('comments', [
            'id' => $comment->id,
            'content' => 'Depois',
            'article_id' => $outroArtigo->id,
        ]);
    }

    #[Test]
    public function deve_ser_possivel_apagar_comentario()
    {
        $comment = Comment::factory()->create();

        $this->delete("/comments/{$comment->id}")
            ->assertRedirect(route('comments.index'))
            ->assertSessionHas('success', 'Comentário deletada com sucesso !');

        $this->assertDatabaseMissing('comments', ['id' => $comment->id]);
    }

    #[Test]
    public function nao_deve_ser_possivel_criar_comentario_sem_texto_ou_sem_artigo()
    {
        $this->from('/comments/create')
            ->post('/comments', ['content' => '', 'article_id' => $this->article->id])
            ->assertRedirect('/comments/create')
            ->assertSessionHasErrors('content')
            ->assertSessionDoesntHaveErrors('article_id');

        $this->from('/comments/create')
            ->post('/comments', ['content' => 'Sem artigo'])
            ->assertRedirect('/comments/create')
            ->assertSessionHasErrors('article_id');

        $this->from('/comments/create')
            ->post('/comments', ['content' => ['a'], 'article_id' => [$this->article->id]])
            ->assertRedirect('/comments/create')
            ->assertSessionHasErrors(['content', 'article_id']);

        $this->assertDatabaseCount('comments', 0);
    }

    #[Test]
    public function nao_deve_ser_possivel_comentar_em_artigo_que_nao_existe()
    {
        $this->from('/comments/create')
            ->post('/comments', ['content' => 'Oi', 'article_id' => 99999])
            ->assertRedirect('/comments/create')
            ->assertSessionHasErrors('article_id');

        $this->assertDatabaseCount('comments', 0);
    }

    #[Test]
    public function erros_de_validacao_aparecem_no_formulario()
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
    public function nao_deve_ser_possivel_atualizar_comentario_com_dados_invalidos()
    {
        $comment = Comment::factory()->create(['content' => 'Antes']);

        $this->from("/comments/{$comment->id}/edit")
            ->put("/comments/{$comment->id}", ['content' => '', 'article_id' => 99999, 'user_id' => 99999])
            ->assertRedirect("/comments/{$comment->id}/edit")
            ->assertSessionHasErrors(['content', 'article_id', 'user_id']);

        $this->assertDatabaseHas('comments', [
            'id' => $comment->id,
            'content' => 'Antes',
            'article_id' => $this->article->id,
            'user_id' => $this->user->id,
        ]);
    }

    #[Test]
    public function atualizar_so_o_texto_mantem_artigo_e_autor()
    {
        $comment = Comment::factory()->create(['content' => 'Antes']);

        $this->put("/comments/{$comment->id}", ['content' => 'So o texto'])
            ->assertRedirect(route('comments.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('comments', [
            'id' => $comment->id,
            'content' => 'So o texto',
            'article_id' => $this->article->id,
            'user_id' => $this->user->id,
        ]);
    }

    #[Test]
    public function atualizar_comentario_aceita_trocar_o_autor()
    {
        $comment = Comment::factory()->create();
        $outro = User::factory()->create();

        $this->put("/comments/{$comment->id}", ['user_id' => $outro->id])
            ->assertRedirect(route('comments.index'));

        $this->assertSame($outro->id, $comment->fresh()->user_id);
    }

    #[Test]
    public function comentario_inexistente_retorna_404()
    {
        $this->get('/comments/99999')->assertNotFound();
        $this->get('/comments/99999/edit')->assertNotFound();
        $this->put('/comments/99999', ['content' => 'x'])->assertNotFound();
        $this->delete('/comments/99999')->assertNotFound();
        $this->get('/comments/abc')->assertNotFound();
    }

    #[Test]
    public function comentario_de_autor_ou_artigo_apagado_continua_na_lista_com_os_campos_em_branco()
    {
        $autor = User::factory()->create(['name' => 'Autor que saiu']);
        $artigo = Article::factory()->create(['title' => 'Artigo que saiu']);
        $comment = Comment::factory()->create([
            'content' => 'Comentario que fica',
            'user_id' => $autor->id,
            'article_id' => $artigo->id,
        ]);
        $autor->delete();
        $artigo->delete();

        $this->get('/comments')
            ->assertOk()
            ->assertSee('Total: 1')
            ->assertSee('Comentario que fica')
            ->assertDontSee('Autor que saiu')
            ->assertDontSee('Artigo que saiu');

        $this->get("/comments/{$comment->id}")
            ->assertOk()
            ->assertSee('Comentario que fica')
            ->assertDontSee('Autor que saiu')
            ->assertDontSee('Artigo que saiu');

        $this->get("/comments/{$comment->id}/edit")
            ->assertOk()
            ->assertSee('Comentario que fica')
            ->assertDontSee('Artigo que saiu');
    }
}
