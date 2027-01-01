<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function a_category_has_many_articles_and_a_deleted_article_is_left_out()
    {
        User::factory()->create();
        $category = Category::factory()->create();
        [$kept, $removed] = Article::factory()->count(2)->create();
        Article::factory()->create();

        $category->articles()->sync([$kept->id, $removed->id]);
        $removed->delete();

        $this->assertSame([$kept->id], $category->articles->pluck('id')->all());
    }

    #[Test]
    public function deleting_a_category_is_a_soft_delete()
    {
        $category = Category::factory()->create();
        $category->delete();

        $this->assertNull(Category::find($category->id));
        $this->assertSoftDeleted('categories', ['id' => $category->id]);
    }
}
