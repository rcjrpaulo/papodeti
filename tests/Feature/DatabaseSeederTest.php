<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function seed_cria_os_dados_de_exemplo()
    {
        $this->seed();

        $this->assertSame(12, User::count());
        $this->assertSame(30, Category::count());
        $this->assertSame(200, Article::count());
        $this->assertSame(300, Comment::count());

        $admin = User::where('email', 'admin@admin.com')->firstOrFail();
        $this->assertTrue((bool) $admin->is_admin);
        $this->assertTrue(Hash::check('admin', $admin->password));

        // Todo artigo sai do seed com pelo menos uma categoria (duas sorteadas, que podem coincidir).
        $this->assertSame(0, Article::doesntHave('categories')->count());
    }
}
