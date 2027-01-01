<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\CategoryArticleUpdateRequest;
use App\Models\Article;
use App\Models\Category;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class CategoryArticleController extends Controller
{
    /**
     * Artigos da categoria: mostra todos, com os ligados marcados.
     */
    public function edit(Category $category): View
    {
        $category->load('articles');
        $articles = Article::select('id', 'title')->get();

        return view('category_articles.edit', compact('category', 'articles'));
    }

    /**
     * Replaces the whole list with what came checked; with nothing checked, every link is removed.
     */
    public function update(CategoryArticleUpdateRequest $request, Category $category): RedirectResponse
    {
        $category->articles()->sync($request->array('articles'));

        return redirect()->route('category_articles.edit', $category->id)->with('success', 'Categoria atualizada com sucesso !');
    }
}
