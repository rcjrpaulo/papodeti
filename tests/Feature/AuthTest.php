<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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
}
