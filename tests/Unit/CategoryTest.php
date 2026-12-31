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
    public function categoria_tem_muitos_artigos_e_artigo_apagado_nao_entra()
    {
        User::factory()->create();
        $category = Category::factory()->create();
        [$fica, $sai] = Article::factory()->count(2)->create();
        Article::factory()->create();

        $category->articles()->sync([$fica->id, $sai->id]);
        $sai->delete();

        $this->assertSame([$fica->id], $category->articles->pluck('id')->all());
    }

    #[Test]
    public function apagar_categoria_e_exclusao_logica()
    {
        $category = Category::factory()->create();
        $category->delete();

        $this->assertNull(Category::find($category->id));
        $this->assertSoftDeleted('categories', ['id' => $category->id]);
    }
}
