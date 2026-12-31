<?php

declare(strict_types=1);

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

    #[Test]
    public function lista_de_usuarios_mostra_total_nome_e_email()
    {
        $this->actingAs(User::factory()->create(['name' => 'Fulano', 'email' => 'fulano@teste.com']));
        User::factory()->count(2)->create();

        $this->get('/users')
            ->assertOk()
            ->assertSee('Total: 3')
            ->assertSee('Fulano')
            ->assertSee('fulano@teste.com');
    }

    #[Test]
    public function nao_existe_cadastro_de_usuario_pelo_painel()
    {
        $this->actingAs(User::factory()->create());

        $this->from('/users')->get('/users/create')->assertRedirect('/users');
        $this->from('/users')->post('/users', ['name' => 'Novo', 'email' => 'novo@teste.com'])->assertRedirect('/users');

        $this->assertDatabaseCount('users', 1);
    }

    #[Test]
    public function tela_de_edicao_mostra_os_dados_e_se_e_admin()
    {
        $this->actingAs(User::factory()->create());
        $admin = User::factory()->create(['name' => 'Chefe', 'email' => 'chefe@teste.com', 'is_admin' => true]);
        $comum = User::factory()->create(['is_admin' => false]);

        $this->get("/users/{$admin->id}/edit")
            ->assertOk()
            ->assertSee('Editar Usuário')
            ->assertSee('value="Chefe"', false)
            ->assertSee('value="chefe@teste.com"', false)
            ->assertSee('id="flexCheckChecked" checked', false);

        $this->get("/users/{$comum->id}/edit")
            ->assertOk()
            ->assertDontSee('id="flexCheckChecked" checked', false);
    }

    #[Test]
    public function deve_ser_possivel_atualizar_usuario_mantendo_o_mesmo_email()
    {
        $user = User::factory()->create([
            'name' => 'nome antes',
            'email' => 'mesmo@email.com',
            'is_admin' => false,
        ]);
        $this->actingAs($user);

        $this->put("/users/{$user->id}", [
            'name' => 'nome depois',
            'email' => 'mesmo@email.com',
            'is_admin' => 1,
        ])
            ->assertRedirect(route('users.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Usuário editado com sucesso !');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'nome depois',
            'email' => 'mesmo@email.com',
            'is_admin' => 1,
        ]);
    }

    #[Test]
    public function nao_deve_ser_possivel_usar_o_email_de_outro_usuario()
    {
        $user = User::factory()->create(['email' => 'meu@email.com']);
        User::factory()->create(['email' => 'outro@email.com']);
        $this->actingAs($user);

        $this->from("/users/{$user->id}/edit")
            ->put("/users/{$user->id}", ['name' => 'x', 'email' => 'outro@email.com', 'is_admin' => 0])
            ->assertRedirect("/users/{$user->id}/edit")
            ->assertSessionHasErrors('email');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'email' => 'meu@email.com']);
    }

    #[Test]
    public function email_e_campo_admin_sao_obrigatorios_e_o_email_precisa_ser_valido()
    {
        $user = User::factory()->create(['name' => 'nome antes', 'email' => 'antes@email.com']);
        $this->actingAs($user);

        $this->from("/users/{$user->id}/edit")
            ->put("/users/{$user->id}", ['name' => 'nome depois'])
            ->assertRedirect("/users/{$user->id}/edit")
            ->assertSessionHasErrors(['email', 'is_admin'])
            ->assertSessionDoesntHaveErrors('name');

        $this->from("/users/{$user->id}/edit")
            ->put("/users/{$user->id}", ['name' => 'nome depois', 'email' => 'nao-e-email', 'is_admin' => 0])
            ->assertRedirect("/users/{$user->id}/edit")
            ->assertSessionHasErrors('email');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'nome antes', 'email' => 'antes@email.com']);
    }

    #[Test]
    public function erros_de_validacao_aparecem_na_tela_de_edicao()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->followingRedirects()
            ->from("/users/{$user->id}/edit")
            ->put("/users/{$user->id}", ['name' => '', 'email' => '', 'is_admin' => 0])
            ->assertOk()
            ->assertSee('Editar Usuário')
            ->assertSee('The name field is required.')
            ->assertSee('The email field is required.');
    }

    #[Test]
    public function atualizar_usuario_nao_muda_a_senha()
    {
        $user = User::factory()->create(['email' => 'senha@email.com']);
        $senhaAntes = $user->password;
        $this->actingAs($user);

        $this->put("/users/{$user->id}", [
            'name' => 'x',
            'email' => 'senha@email.com',
            'is_admin' => 0,
            'password' => 'tentativa',
        ])->assertRedirect(route('users.index'));

        $this->assertSame($senhaAntes, $user->fresh()->password);
    }

    #[Test]
    public function deve_ser_possivel_apagar_outro_usuario_com_exclusao_logica()
    {
        $this->actingAs(User::factory()->create());
        $outro = User::factory()->create(['email' => 'apagado@email.com']);

        $this->delete("/users/{$outro->id}")
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success', 'Usuário deletado com sucesso !');

        $this->assertSoftDeleted('users', ['id' => $outro->id]);

        $this->get('/users')->assertOk()->assertSee('Total: 1')->assertDontSee('apagado@email.com');
        $this->get("/users/{$outro->id}")->assertNotFound();
    }

    #[Test]
    public function usuario_nao_pode_apagar_a_si_mesmo()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->delete("/users/{$user->id}")
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('error', 'Não deve ser possível o usuário se excluir')
            ->assertSessionMissing('success');

        $this->assertNotSoftDeleted('users', ['id' => $user->id]);
    }

    #[Test]
    public function usuario_comum_tem_o_mesmo_acesso_de_um_admin()
    {
        $comum = User::factory()->create(['is_admin' => false]);
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($comum);

        $this->get('/users')->assertOk();
        $this->get("/users/{$admin->id}/edit")->assertOk();

        $this->delete("/users/{$admin->id}")->assertRedirect(route('users.index'));

        $this->assertSoftDeleted('users', ['id' => $admin->id]);
    }

    #[Test]
    public function usuario_inexistente_retorna_404()
    {
        $this->actingAs(User::factory()->create());

        $this->get('/users/99999')->assertNotFound();
        $this->get('/users/99999/edit')->assertNotFound();
        $this->put('/users/99999', ['name' => 'x', 'email' => 'x@x.com', 'is_admin' => 0])->assertNotFound();
        $this->delete('/users/99999')->assertNotFound();
    }

    #[Test]
    public function mensagens_de_sucesso_e_erro_aparecem_na_tela()
    {
        $user = User::factory()->create();
        $outro = User::factory()->create();
        $this->actingAs($user);

        $this->followingRedirects()
            ->delete("/users/{$user->id}")
            ->assertOk()
            ->assertSee('alert-danger')
            ->assertSee('Não deve ser possível o usuário se excluir');

        $this->followingRedirects()
            ->delete("/users/{$outro->id}")
            ->assertOk()
            ->assertSee('alert-success')
            ->assertSee('Usuário deletado com sucesso !');

        $this->withSession(['warning' => 'Aviso de teste'])
            ->get('/users')
            ->assertOk()
            ->assertSee('alert-warning')
            ->assertSee('Aviso de teste');
    }
}
