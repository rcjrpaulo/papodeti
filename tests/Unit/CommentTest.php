<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Article;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CommentTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function comentario_pertence_a_um_usuario_e_a_um_artigo()
    {
        $user = User::factory()->create();
        $article = Article::factory()->create();
        $comment = Comment::factory()->create();

        $this->assertTrue($comment->user->is($user));
        $this->assertTrue($comment->article->is($article));
    }

    #[Test]
    public function user_admin_so_devolve_o_autor_quando_ele_e_admin()
    {
        $admin = User::factory()->create(['is_admin' => true]);
        Article::factory()->create();
        $comment = Comment::factory()->create(['user_id' => $admin->id]);

        $this->assertTrue($comment->userAdmin->is($admin));
        $this->assertNull($comment->userNotAdmin);
    }

    #[Test]
    public function user_not_admin_so_devolve_o_autor_quando_ele_nao_e_admin()
    {
        $comum = User::factory()->create(['is_admin' => false]);
        Article::factory()->create();
        $comment = Comment::factory()->create(['user_id' => $comum->id]);

        $this->assertTrue($comment->userNotAdmin->is($comum));
        $this->assertNull($comment->userAdmin);
    }

    #[Test]
    public function apagar_comentario_remove_o_registro_de_verdade()
    {
        User::factory()->create();
        Article::factory()->create();
        $comment = Comment::factory()->create();

        $comment->delete();

        $this->assertDatabaseMissing('comments', ['id' => $comment->id]);
    }
}
