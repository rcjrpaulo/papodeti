<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CategoryArticleController extends Controller
{
    public function edit(Category $category)
    {
        $category->load('articles');
        $articles = Article::select('id', 'title')->get();

        return view('category_articles.edit', compact('category', 'articles'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @return Response
     */
    public function update(Request $request, Category $category)
    {
        $request->validate([
            'articles' => ['nullable', 'array'],
            'articles.*' => ['integer', 'exists:articles,id'],
        ]);

        $category->articles()->sync($request->articles ?? []);

        session()->flash('success', 'Categoria atualizada com sucesso !');

        return redirect()->route('category_articles.edit', $category->id);
    }
}
