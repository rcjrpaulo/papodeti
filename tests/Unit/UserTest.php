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
    public function the_admin_scope_returns_only_administrators()
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $regular = User::factory()->create(['is_admin' => false]);

        $this->assertSame([$admin->id], User::admin()->pluck('id')->all());
        $this->assertSame([$regular->id], User::notAdmin()->pluck('id')->all());
    }

    #[Test]
    public function a_new_user_is_not_admin_by_default()
    {
        $user = User::create(['name' => 'New', 'email' => 'new@test.com', 'password' => 'secret']);

        $this->assertFalse((bool) $user->fresh()->is_admin);
    }

    #[Test]
    public function a_user_has_many_comments()
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        Article::factory()->create();
        $mine = Comment::factory()->count(2)->create(['user_id' => $user->id]);
        Comment::factory()->create(['user_id' => $other->id]);

        $this->assertEqualsCanonicalizing($mine->pluck('id')->all(), $user->comments->pluck('id')->all());
    }

    #[Test]
    public function the_password_is_stored_hashed_and_does_not_appear_when_converted_to_array()
    {
        $user = User::factory()->create(['password' => 'secret']);

        $this->assertNotSame('secret', $user->password);
        $this->assertTrue(Hash::check('secret', $user->password));
        $this->assertArrayNotHasKey('password', $user->toArray());
        $this->assertArrayNotHasKey('remember_token', $user->toArray());
    }

    #[Test]
    public function deleting_a_user_is_a_soft_delete()
    {
        $user = User::factory()->create();
        $user->delete();

        $this->assertNull(User::find($user->id));
        $this->assertNotNull(User::withTrashed()->find($user->id)->deleted_at);
    }

    #[Test]
    public function email_verified_at_becomes_a_date()
    {
        $user = User::factory()->create(['email_verified_at' => '2021-02-24 10:00:00']);

        $this->assertSame('2021-02-24', $user->fresh()->email_verified_at->toDateString());
    }
}
