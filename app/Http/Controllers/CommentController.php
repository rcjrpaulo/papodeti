<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\CommentStoreRequest;
use App\Http\Requests\CommentUpdateRequest;
use App\Models\Article;
use App\Models\Comment;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class CommentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $comments = Comment::select('id', 'content', 'user_id', 'article_id')
            ->with(['user:id,name', 'article:id,title'])
            ->get();

        return view('comments.index', compact('comments'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        $articles = Article::select('id', 'title')->get();

        return view('comments.create', compact('articles'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(CommentStoreRequest $request): RedirectResponse
    {
        // The author is always the logged-in user, even if the form sends another one.
        Comment::create([...$request->validated(), 'user_id' => auth()->id()]);

        return redirect()->route('comments.index')->with('success', 'Comentário criado com sucesso !');
    }

    /**
     * Display the specified resource.
     */
    public function show(Comment $comment): View
    {
        $comment->load(['user:id,name', 'article:id,title']);

        return view('comments.show', compact('comment'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Comment $comment): View
    {
        $comment->load(['user:id,name', 'article:id,title']);
        $articles = Article::select('id', 'title')->get();

        return view('comments.edit', compact('comment', 'articles'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(CommentUpdateRequest $request, Comment $comment): RedirectResponse
    {
        $comment->update($request->validated());

        return redirect()->route('comments.index')->with('success', 'Comentário atualizado com sucesso !');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Comment $comment): RedirectResponse
    {
        $comment->delete();

        return redirect()->route('comments.index')->with('success', 'Comentário deletada com sucesso !');
    }
}
