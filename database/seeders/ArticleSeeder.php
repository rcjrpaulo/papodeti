<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Category;
use Illuminate\Database\Seeder;

class ArticleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Article::factory()
            ->count(200)
            ->create()
            ->each(function ($article) {
                $categories = [
                    Category::all()->random()->id,
                    Category::all()->random()->id,
                ];
                $article->categories()->sync($categories);
            });
    }
}
