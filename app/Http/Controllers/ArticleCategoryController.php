<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ArticleCategoryUpdateRequest;
use App\Models\Article;
use App\Models\Category;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class ArticleCategoryController extends Controller
{
    /**
     * Categorias do artigo: mostra todas, com as ligadas marcadas.
     */
    public function edit(Article $article): View
    {
        $categories = Category::select('id', 'name')->get();
        $article->load('categories');

        return view('article_categories.edit', compact('article', 'categories'));
    }

    /**
     * Troca a lista inteira pelo que veio marcado; sem nada marcado, todas as ligações saem.
     */
    public function update(ArticleCategoryUpdateRequest $request, Article $article): RedirectResponse
    {
        $article->categories()->sync($request->array('categories'));

        return redirect()->route('article_categories.edit', $article->id)->with('success', 'Artigo atualizado com sucesso !');
    }
}
