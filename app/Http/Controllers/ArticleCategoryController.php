<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ArticleCategoryController extends Controller
{
    /**
     * @return Application|Factory|View
     */
    public function edit(Article $article)
    {
        $categories = Category::select('id', 'name')->get();
        $article->load('categories');

        return view('article_categories.edit', compact('article', 'categories'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @return Response
     */
    public function update(Request $request, Article $article)
    {
        $request->validate([
            'categories' => ['nullable', 'array'],
            'categories.*' => ['integer', 'exists:categories,id'],
        ]);

        $article->categories()->sync($request->categories ?? []);

        session()->flash('success', 'Artigo atualizado com sucesso !');

        return redirect()->route('article_categories.edit', $article->id);
    }
}
