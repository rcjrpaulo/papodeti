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
    public function listing_users_without_a_login_redirects_to_the_login()
    {
        $response = $this->get('/users');

        $response->assertRedirect('/login');
    }

    #[Test]
    public function it_is_possible_to_list_users()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->get('/users')
            ->assertOk();
    }

    #[Test]
    public function it_is_possible_to_view_the_user_details()
    {
        $user = User::factory()->create([
            'name' => 'testuser',
            'email' => 'test@test.com',
        ]);
        $this->actingAs($user);

        $this->get('/users/1')
            ->assertOk()
            ->assertSee('testuser')
            ->assertSee('test@test.com');
    }

    #[Test]
    public function it_is_possible_to_update_a_user()
    {
        $user = User::factory()->create([
            'name' => 'name before',
            'email' => 'email@before.com',
        ]);
        $this->actingAs($user);

        $updateData = [
            'name' => 'name after',
            'email' => 'email@after.com',
            'is_admin' => true,
        ];

        $this->put('/users/1', $updateData);

        $this->assertDatabaseCount('users', 1);

        $this->assertDatabaseHas('users', [
            'email' => 'email@after.com',
        ]);

        $this->assertDatabaseMissing('users', [
            'email' => 'email@before.com',
        ]);
    }

    #[Test]
    public function it_is_not_possible_to_update_a_user_without_sending_the_name()
    {
        $user = User::factory()->create([
            'name' => 'name before',
            'email' => 'email@before.com',
        ]);
        $this->actingAs($user);

        $updateData = [
            'name' => '',
            'email' => 'email@after.com',
            'is_admin' => true,
        ];

        $this->put('/users/1', $updateData)
            ->assertStatus(302);

        $this->assertDatabaseMissing('users', [
            'email' => 'email@after.com',
        ]);

        $this->assertDatabaseCount('users', 1);
    }

    #[Test]
    public function the_user_list_shows_total_name_and_email()
    {
        $this->actingAs(User::factory()->create(['name' => 'Someone', 'email' => 'someone@test.com']));
        User::factory()->count(2)->create();

        $this->get('/users')
            ->assertOk()
            ->assertSee('Total: 3')
            ->assertSee('Someone')
            ->assertSee('someone@test.com');
    }

    #[Test]
    public function there_is_no_user_creation_through_the_panel()
    {
        $this->actingAs(User::factory()->create());

        $this->from('/users')->get('/users/create')->assertRedirect('/users');
        $this->from('/users')->post('/users', ['name' => 'New', 'email' => 'new@test.com'])->assertRedirect('/users');

        $this->assertDatabaseCount('users', 1);
    }

    #[Test]
    public function the_edit_page_shows_the_data_and_whether_the_user_is_admin()
    {
        $this->actingAs(User::factory()->create());
        $admin = User::factory()->create(['name' => 'Boss', 'email' => 'boss@test.com', 'is_admin' => true]);
        $regular = User::factory()->create(['is_admin' => false]);

        $this->get("/users/{$admin->id}/edit")
            ->assertOk()
            ->assertSee('Editar Usuário')
            ->assertSee('value="Boss"', false)
            ->assertSee('value="boss@test.com"', false)
            ->assertSee('id="flexCheckChecked" checked', false);

        $this->get("/users/{$regular->id}/edit")
            ->assertOk()
            ->assertDontSee('id="flexCheckChecked" checked', false);
    }

    #[Test]
    public function it_is_possible_to_update_a_user_keeping_the_same_email()
    {
        $user = User::factory()->create([
            'name' => 'name before',
            'email' => 'same@email.com',
            'is_admin' => false,
        ]);
        $this->actingAs($user);

        $this->put("/users/{$user->id}", [
            'name' => 'name after',
            'email' => 'same@email.com',
            'is_admin' => 1,
        ])
            ->assertRedirect(route('users.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Usuário editado com sucesso !');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'name after',
            'email' => 'same@email.com',
            'is_admin' => 1,
        ]);
    }

    #[Test]
    public function it_is_not_possible_to_use_the_email_of_another_user()
    {
        $user = User::factory()->create(['email' => 'mine@email.com']);
        User::factory()->create(['email' => 'other@email.com']);
        $this->actingAs($user);

        $this->from("/users/{$user->id}/edit")
            ->put("/users/{$user->id}", ['name' => 'x', 'email' => 'other@email.com', 'is_admin' => 0])
            ->assertRedirect("/users/{$user->id}/edit")
            ->assertSessionHasErrors('email');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'email' => 'mine@email.com']);
    }

    #[Test]
    public function email_and_the_admin_field_are_required_and_the_email_must_be_valid()
    {
        $user = User::factory()->create(['name' => 'name before', 'email' => 'before@email.com']);
        $this->actingAs($user);

        $this->from("/users/{$user->id}/edit")
            ->put("/users/{$user->id}", ['name' => 'name after'])
            ->assertRedirect("/users/{$user->id}/edit")
            ->assertSessionHasErrors(['email', 'is_admin'])
            ->assertSessionDoesntHaveErrors('name');

        $this->from("/users/{$user->id}/edit")
            ->put("/users/{$user->id}", ['name' => 'name after', 'email' => 'not-an-email', 'is_admin' => 0])
            ->assertRedirect("/users/{$user->id}/edit")
            ->assertSessionHasErrors('email');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'name before', 'email' => 'before@email.com']);
    }

    #[Test]
    public function validation_errors_show_up_on_the_edit_page()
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
    public function updating_a_user_does_not_change_the_password()
    {
        $user = User::factory()->create(['email' => 'password@email.com']);
        $passwordBefore = $user->password;
        $this->actingAs($user);

        $this->put("/users/{$user->id}", [
            'name' => 'x',
            'email' => 'password@email.com',
            'is_admin' => 0,
            'password' => 'attempt',
        ])->assertRedirect(route('users.index'));

        $this->assertSame($passwordBefore, $user->fresh()->password);
    }

    #[Test]
    public function it_is_possible_to_soft_delete_another_user()
    {
        $this->actingAs(User::factory()->create());
        $other = User::factory()->create(['email' => 'deleted@email.com']);

        $this->delete("/users/{$other->id}")
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success', 'Usuário deletado com sucesso !');

        $this->assertSoftDeleted('users', ['id' => $other->id]);

        $this->get('/users')->assertOk()->assertSee('Total: 1')->assertDontSee('deleted@email.com');
        $this->get("/users/{$other->id}")->assertNotFound();
    }

    #[Test]
    public function a_user_cannot_delete_themselves()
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
    public function a_regular_user_has_the_same_access_as_an_admin()
    {
        $regular = User::factory()->create(['is_admin' => false]);
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($regular);

        $this->get('/users')->assertOk();
        $this->get("/users/{$admin->id}/edit")->assertOk();

        $this->delete("/users/{$admin->id}")->assertRedirect(route('users.index'));

        $this->assertSoftDeleted('users', ['id' => $admin->id]);
    }

    #[Test]
    public function a_user_that_does_not_exist_returns_404()
    {
        $this->actingAs(User::factory()->create());

        $this->get('/users/99999')->assertNotFound();
        $this->get('/users/99999/edit')->assertNotFound();
        $this->put('/users/99999', ['name' => 'x', 'email' => 'x@x.com', 'is_admin' => 0])->assertNotFound();
        $this->delete('/users/99999')->assertNotFound();
    }

    #[Test]
    public function success_and_error_messages_show_up_on_the_screen()
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($user);

        $this->followingRedirects()
            ->delete("/users/{$user->id}")
            ->assertOk()
            ->assertSee('alert-danger')
            ->assertSee('Não deve ser possível o usuário se excluir');

        $this->followingRedirects()
            ->delete("/users/{$other->id}")
            ->assertOk()
            ->assertSee('alert-success')
            ->assertSee('Usuário deletado com sucesso !');

        $this->withSession(['warning' => 'Test notice'])
            ->get('/users')
            ->assertOk()
            ->assertSee('alert-warning')
            ->assertSee('Test notice');
    }
}
