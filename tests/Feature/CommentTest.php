<?php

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
}
