<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ArticleController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        $articles = Article::select('id', 'title', 'user_id')->with('user:id,name')->get();

        return View('articles.index', compact('articles'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create()
    {
        return View('articles.create');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @return Response
     */
    public function store(Request $request)
    {
        $request->validate([
            'title' => ['required', 'string'],
            'content' => ['required', 'string'],
        ]);

        $createData = $request->only('title', 'content', 'user_id');
        $createData['user_id'] = auth()->user()->id;
        Article::create($createData);

        session()->flash('success', 'Artigo criado com sucesso !');

        return redirect()->route('articles.index');
    }

    /**
     * Display the specified resource.
     *
     * @return Response
     */
    public function show(Article $article)
    {
        $article->load('user');

        return view('articles.show', compact('article'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @return Response
     */
    public function edit(Article $article)
    {
        $article->load('user');

        return view('articles.edit', compact('article'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @return Response
     */
    public function update(Request $request, Article $article)
    {
        $request->validate([
            'title' => ['sometimes', 'required', 'string'],
            'content' => ['sometimes', 'required', 'string'],
            'user_id' => ['sometimes', 'required', 'integer', 'exists:users,id'],
        ]);

        $article->update($request->only('title', 'content', 'user_id'));

        session()->flash('success', 'Artigo atualizado com sucesso !');

        return redirect()->route('articles.index');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @return Response
     */
    public function destroy(Article $article)
    {
        $article->delete();

        session()->flash('success', 'Artigo deletado com sucesso !');

        return redirect()->route('articles.index');
    }
}
