<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserTest extends TestCase
{
    use DatabaseMigrations;

    #[Test]
    public function se_tentar_listar_usuarios_sem_login_redirecionar_para_login()
    {
        $response = $this->get('/users');

        $response->assertRedirect('/login');
    }

    #[Test]
    public function deve_ser_possivel_listar_usuarios()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->get('/users')
            ->assertOk();
    }

    #[Test]
    public function deve_ser_possivel_visualizar_detalhes_do_usuario()
    {
        $user = User::factory()->create([
            'name' => 'userteste',
            'email' => 'teste@teste.com',
        ]);
        $this->actingAs($user);

        $this->get('/users/1')
            ->assertOk()
            ->assertSee('userteste')
            ->assertSee('teste@teste.com');
    }

    #[Test]
    public function deve_ser_possivel_atualizar_usuario()
    {
        $user = User::factory()->create([
            'name' => 'nome antes',
            'email' => 'email@antes.com',
        ]);
        $this->actingAs($user);

        $updateData = [
            'name' => 'nome depois',
            'email' => 'email@depois.com',
            'is_admin' => true,
        ];

        $this->put('/users/1', $updateData);

        $this->assertDatabaseCount('users', 1);

        $this->assertDatabaseHas('users', [
            'email' => 'email@depois.com',
        ]);

        $this->assertDatabaseMissing('users', [
            'email' => 'email@antes.com',
        ]);
    }

    #[Test]
    public function nao_deve_ser_possivel_atualizar_usuario_sem_passar_name()
    {
        $user = User::factory()->create([
            'name' => 'nome antes',
            'email' => 'email@antes.com',
        ]);
        $this->actingAs($user);

        $updateData = [
            'name' => '',
            'email' => 'email@depois.com',
            'is_admin' => true,
        ];

        $this->put('/users/1', $updateData)
            ->assertStatus(302);

        $this->assertDatabaseMissing('users', [
            'email' => 'email@depois.com',
        ]);

        $this->assertDatabaseCount('users', 1);
    }
}
