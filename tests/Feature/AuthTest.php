<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function pagina_inicial_e_publica()
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Login')
            ->assertSee('Register');
    }

    #[Test]
    public function telas_de_login_e_cadastro_sao_exibidas_para_visitantes()
    {
        $this->get('/login')->assertOk()->assertSee('Login');
        $this->get('/register')->assertOk()->assertSee('Register');
        $this->get('/password/reset')->assertOk()->assertSee('Reset Password');
    }

    public static function rotasProtegidas(): array
    {
        return [
            ['/home'],
            ['/users'],
            ['/articles'],
            ['/articles/create'],
            ['/categories'],
            ['/categories/create'],
            ['/comments'],
            ['/comments/create'],
            ['/article_categories/1/edit'],
            ['/category_articles/1/edit'],
            ['/password/confirm'],
        ];
    }

    #[Test]
    #[DataProvider('rotasProtegidas')]
    public function visitante_e_redirecionado_para_o_login(string $uri)
    {
        $this->get($uri)->assertRedirect('/login');
    }

    #[Test]
    public function deve_ser_possivel_fazer_login_e_ir_para_a_home()
    {
        $user = User::factory()->create([
            'email' => 'admin@admin.com',
            'password' => Hash::make('admin'),
        ]);

        $this->post('/login', ['email' => 'admin@admin.com', 'password' => 'admin'])
            ->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);

        $this->get('/home')
            ->assertOk()
            ->assertSee('You are logged in!')
            ->assertSee($user->name);
    }

    #[Test]
    public function nao_deve_ser_possivel_fazer_login_com_senha_errada()
    {
        User::factory()->create([
            'email' => 'admin@admin.com',
            'password' => Hash::make('admin'),
        ]);

        $this->from('/login')
            ->post('/login', ['email' => 'admin@admin.com', 'password' => 'errada'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    #[Test]
    public function usuario_logado_nao_ve_a_tela_de_login()
    {
        $this->actingAs(User::factory()->create());

        $this->get('/login')->assertRedirect(route('home'));
    }

    #[Test]
    public function deve_ser_possivel_se_cadastrar()
    {
        $this->post('/register', [
            'name' => 'Novo Usuario',
            'email' => 'novo@teste.com',
            'password' => 'senha1234',
            'password_confirmation' => 'senha1234',
        ])->assertRedirect('/home');

        $user = User::where('email', 'novo@teste.com')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertSame('Novo Usuario', $user->name);
        $this->assertFalse((bool) $user->is_admin);
        $this->assertTrue(Hash::check('senha1234', $user->password));
    }

    #[Test]
    public function deve_ser_possivel_sair()
    {
        $this->actingAs(User::factory()->create());

        $this->post('/logout')->assertRedirect('/');

        $this->assertGuest();
    }

    #[Test]
    public function login_exige_email_e_senha()
    {
        $this->from('/login')
            ->post('/login', [])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email', 'password']);

        $this->assertGuest();
    }

    #[Test]
    public function login_sempre_leva_para_a_home_mesmo_vindo_de_outra_pagina()
    {
        User::factory()->create(['email' => 'admin@admin.com', 'password' => Hash::make('admin')]);

        $this->get('/articles')->assertRedirect('/login');

        $this->post('/login', ['email' => 'admin@admin.com', 'password' => 'admin'])
            ->assertRedirect(route('home'));
    }

    #[Test]
    public function login_troca_o_identificador_da_sessao()
    {
        User::factory()->create(['email' => 'admin@admin.com', 'password' => Hash::make('admin')]);

        $this->get('/login')->assertOk();
        $sessaoAntes = session()->getId();

        $this->post('/login', ['email' => 'admin@admin.com', 'password' => 'admin'])
            ->assertRedirect(route('home'));

        $this->assertAuthenticated();
        $this->assertNotSame($sessaoAntes, session()->getId());
    }

    #[Test]
    public function login_e_bloqueado_depois_de_cinco_tentativas_erradas()
    {
        User::factory()->create(['email' => 'admin@admin.com', 'password' => Hash::make('admin')]);

        foreach (range(1, 5) as $tentativa) {
            $this->from('/login')
                ->post('/login', ['email' => 'admin@admin.com', 'password' => 'errada'])
                ->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);
        }

        // Na sexta tentativa nem a senha certa entra.
        $response = $this->from('/login')
            ->post('/login', ['email' => 'admin@admin.com', 'password' => 'admin'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertStringContainsString('Too many login attempts', session('errors')->first('email'));
        $this->assertGuest();
    }

    #[Test]
    public function login_com_sucesso_zera_a_contagem_de_tentativas_erradas()
    {
        User::factory()->create(['email' => 'admin@admin.com', 'password' => Hash::make('admin')]);

        foreach (range(1, 4) as $tentativa) {
            $this->post('/login', ['email' => 'admin@admin.com', 'password' => 'errada']);
        }

        $this->post('/login', ['email' => 'admin@admin.com', 'password' => 'admin'])
            ->assertRedirect(route('home'));
        $this->post('/logout');

        // Se a contagem não fosse zerada, a segunda tentativa abaixo já estaria bloqueada.
        foreach (range(1, 2) as $tentativa) {
            $this->from('/login')
                ->post('/login', ['email' => 'admin@admin.com', 'password' => 'errada'])
                ->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);
        }
    }

    #[Test]
    public function usuario_apagado_nao_consegue_fazer_login()
    {
        $user = User::factory()->create(['email' => 'apagado@teste.com', 'password' => Hash::make('admin')]);
        $user->delete();

        $this->from('/login')
            ->post('/login', ['email' => 'apagado@teste.com', 'password' => 'admin'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    #[Test]
    public function cadastro_valida_nome_email_e_senha()
    {
        User::factory()->create(['email' => 'existe@teste.com']);

        $this->from('/register')
            ->post('/register', [
                'name' => '',
                'email' => 'existe@teste.com',
                'password' => 'curta',
                'password_confirmation' => 'curta',
            ])
            ->assertRedirect('/register')
            ->assertSessionHasErrors(['name', 'email', 'password']);

        $this->from('/register')
            ->post('/register', [
                'name' => 'Fulano',
                'email' => 'nao-e-email',
                'password' => 'senha1234',
                'password_confirmation' => 'outra-senha',
            ])
            ->assertRedirect('/register')
            ->assertSessionHasErrors(['email', 'password'])
            ->assertSessionDoesntHaveErrors('name');

        $this->from('/register')
            ->post('/register', [
                'name' => str_repeat('a', 256),
                'email' => 'novo@teste.com',
                'password' => 'senha1234',
                'password_confirmation' => 'senha1234',
            ])
            ->assertRedirect('/register')
            ->assertSessionHasErrors('name');

        $this->assertDatabaseCount('users', 1);
        $this->assertGuest();
    }

    #[Test]
    public function cadastro_ignora_tentativa_de_virar_admin()
    {
        $this->post('/register', [
            'name' => 'Esperto',
            'email' => 'esperto@teste.com',
            'password' => 'senha1234',
            'password_confirmation' => 'senha1234',
            'is_admin' => 1,
        ])->assertRedirect('/home');

        $this->assertDatabaseHas('users', ['email' => 'esperto@teste.com', 'is_admin' => 0]);
    }

    #[Test]
    public function deve_ser_possivel_redefinir_a_senha_pelo_link_enviado_por_email()
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'esqueci@teste.com', 'password' => Hash::make('senha-antiga')]);

        $this->from('/password/reset')
            ->post('/password/email', ['email' => 'esqueci@teste.com'])
            ->assertRedirect('/password/reset')
            ->assertSessionHas('status');

        $this->assertDatabaseHas('password_resets', ['email' => 'esqueci@teste.com']);

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$token) {
            $token = $notification->token;

            return true;
        });

        $this->get("/password/reset/{$token}?email=esqueci@teste.com")
            ->assertOk()
            ->assertSee('Reset Password');

        $this->post('/password/reset', [
            'token' => $token,
            'email' => 'esqueci@teste.com',
            'password' => 'senha-nova-123',
            'password_confirmation' => 'senha-nova-123',
        ])->assertRedirect('/home');

        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check('senha-nova-123', $user->fresh()->password));
        $this->assertDatabaseMissing('password_resets', ['email' => 'esqueci@teste.com']);
    }

    #[Test]
    public function pedido_de_nova_senha_para_email_desconhecido_nao_envia_nada()
    {
        Notification::fake();

        $this->from('/password/reset')
            ->post('/password/email', ['email' => 'ninguem@teste.com'])
            ->assertRedirect('/password/reset')
            ->assertSessionHasErrors('email');

        Notification::assertNothingSent();
        $this->assertDatabaseCount('password_resets', 0);
    }

    #[Test]
    public function nao_deve_ser_possivel_redefinir_a_senha_com_token_invalido()
    {
        $user = User::factory()->create(['email' => 'esqueci@teste.com', 'password' => Hash::make('senha-antiga')]);

        $this->from('/password/reset/token-falso')
            ->post('/password/reset', [
                'token' => 'token-falso',
                'email' => 'esqueci@teste.com',
                'password' => 'senha-nova-123',
                'password_confirmation' => 'senha-nova-123',
            ])
            ->assertRedirect('/password/reset/token-falso')
            ->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('senha-antiga', $user->fresh()->password));
        $this->assertGuest();
    }

    #[Test]
    public function confirmacao_de_senha_exige_a_senha_certa()
    {
        $this->actingAs(User::factory()->create(['password' => Hash::make('admin')]));

        $this->get('/password/confirm')->assertOk()->assertSee('Confirm Password');

        $this->from('/password/confirm')
            ->post('/password/confirm', ['password' => 'errada'])
            ->assertRedirect('/password/confirm')
            ->assertSessionHasErrors('password');

        $this->post('/password/confirm', ['password' => 'admin'])
            ->assertRedirect('/home')
            ->assertSessionHasNoErrors();
    }

    #[Test]
    public function verificacao_de_email_nao_esta_ligada_nas_rotas()
    {
        $this->assertFalse(Route::has('verification.notice'));
        $this->assertFalse(Route::has('verification.verify'));

        $this->actingAs(User::factory()->create(['email_verified_at' => null]));

        $this->get('/email/verify')->assertNotFound();
        $this->get('/home')->assertOk();
    }

    #[Test]
    public function comando_inspire_mostra_uma_frase()
    {
        $this->artisan('inspire')
            ->expectsOutputToContain('—')
            ->assertSuccessful();
    }
}
