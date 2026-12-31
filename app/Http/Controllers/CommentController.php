<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CommentController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        $comments = Comment::select('id', 'content', 'user_id', 'article_id')
            ->with(['user:id,name', 'article:id,title'])
            ->get();

        return view('comments.index', compact('comments'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create()
    {
        $articles = Article::select('id', 'title')->get();

        return View('comments.create', compact('articles'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @return Response
     */
    public function store(Request $request)
    {
        $request->validate([
            'content' => ['required', 'string'],
            'article_id' => ['required', 'integer', 'exists:articles,id'],
        ]);

        $createData = $request->only('content', 'user_id', 'article_id');
        $createData['user_id'] = auth()->user()->id;

        Comment::create($createData);

        session()->flash('success', 'Comentário criado com sucesso !');

        return redirect()->route('comments.index');
    }

    /**
     * Display the specified resource.
     *
     * @return Response
     */
    public function show(Comment $comment)
    {
        $comment = $comment->load(['user:id,name', 'article:id,title']);

        return view('comments.show', compact('comment'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @return Response
     */
    public function edit(Comment $comment)
    {
        $comment = $comment->load(['user:id,name', 'article:id,title']);

        $articles = Article::select('id', 'title')->get();

        return view('comments.edit', compact('comment', 'articles'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @return Response
     */
    public function update(Request $request, Comment $comment)
    {
        $request->validate([
            'content' => ['sometimes', 'required', 'string'],
            'article_id' => ['sometimes', 'required', 'integer', 'exists:articles,id'],
            'user_id' => ['sometimes', 'required', 'integer', 'exists:users,id'],
        ]);

        $comment->update($request->only('content', 'user_id', 'article_id'));

        session()->flash('success', 'Comentário atualizado com sucesso !');

        return redirect()->route('comments.index');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @return Response
     */
    public function destroy(Comment $comment)
    {
        $comment->delete();

        session()->flash('success', 'Comentário deletada com sucesso !');

        return redirect()->route('comments.index');
    }
}
