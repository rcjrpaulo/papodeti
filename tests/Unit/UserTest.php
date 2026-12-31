<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Article;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function scope_admin_traz_so_administradores()
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $comum = User::factory()->create(['is_admin' => false]);

        $this->assertSame([$admin->id], User::admin()->pluck('id')->all());
        $this->assertSame([$comum->id], User::notAdmin()->pluck('id')->all());
    }

    #[Test]
    public function usuario_novo_nao_e_admin_por_padrao()
    {
        $user = User::create(['name' => 'Novo', 'email' => 'novo@teste.com', 'password' => 'segredo']);

        $this->assertFalse((bool) $user->fresh()->is_admin);
    }

    #[Test]
    public function usuario_tem_muitos_comentarios()
    {
        $user = User::factory()->create();
        $outro = User::factory()->create();
        Article::factory()->create();
        $meus = Comment::factory()->count(2)->create(['user_id' => $user->id]);
        Comment::factory()->create(['user_id' => $outro->id]);

        $this->assertEqualsCanonicalizing($meus->pluck('id')->all(), $user->comments->pluck('id')->all());
    }

    #[Test]
    public function senha_e_guardada_com_hash_e_nao_aparece_ao_converter_para_array()
    {
        $user = User::factory()->create(['password' => 'segredo']);

        $this->assertNotSame('segredo', $user->password);
        $this->assertTrue(Hash::check('segredo', $user->password));
        $this->assertArrayNotHasKey('password', $user->toArray());
        $this->assertArrayNotHasKey('remember_token', $user->toArray());
    }

    #[Test]
    public function apagar_usuario_e_exclusao_logica()
    {
        $user = User::factory()->create();
        $user->delete();

        $this->assertNull(User::find($user->id));
        $this->assertNotNull(User::withTrashed()->find($user->id)->deleted_at);
    }

    #[Test]
    public function email_verified_at_vira_data()
    {
        $user = User::factory()->create(['email_verified_at' => '2021-02-24 10:00:00']);

        $this->assertSame('2021-02-24', $user->fresh()->email_verified_at->toDateString());
    }
}
