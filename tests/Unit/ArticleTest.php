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
    public function artigo_pertence_a_um_usuario()
    {
        $article = Article::factory()->create();

        $this->assertTrue($article->user->is($this->user));
    }

    #[Test]
    public function artigo_tem_muitas_categorias_pela_tabela_article_category()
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
    public function artigo_tem_muitos_comentarios()
    {
        $article = Article::factory()->create();
        $outro = Article::factory()->create();
        $meus = Comment::factory()->count(2)->create(['article_id' => $article->id]);
        Comment::factory()->create(['article_id' => $outro->id]);

        $this->assertEqualsCanonicalizing($meus->pluck('id')->all(), $article->comments->pluck('id')->all());
    }

    #[Test]
    public function titulo_maiusculo_devolve_o_titulo_em_caixa_alta()
    {
        $article = Article::factory()->create(['title' => 'Olá, programação']);

        $this->assertSame('OLÁ, PROGRAMAÇÃO', $article->titulo_maiusculo);
        $this->assertSame('Olá, programação', $article->title);
    }

    #[Test]
    public function apagar_artigo_e_exclusao_logica_e_mantem_os_comentarios()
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
    public function so_titulo_conteudo_e_autor_podem_ser_preenchidos_em_massa()
    {
        $article = Article::create([
            'title' => 'Titulo',
            'content' => 'Conteudo',
            'user_id' => $this->user->id,
            'deleted_at' => now(),
        ]);

        $this->assertNull($article->fresh()->deleted_at);
    }
}
