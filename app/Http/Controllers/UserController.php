<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\UserUpdateRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        $users = User::select('id', 'name', 'email')->get();

        return View('users.index', compact('users'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create()
    {
        return back();
    }

    /**
     * Store a newly created resource in storage.
     *
     * @return Response
     */
    public function store(Request $request)
    {
        return back();
    }

    /**
     * Display the specified resource.
     *
     * @return Response
     */
    public function show(User $user)
    {
        return View('users.show', compact('user'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @return Response
     */
    public function edit(User $user)
    {
        return View('users.edit', compact('user'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  Request  $request
     * @return Response
     */
    public function update(UserUpdateRequest $request, User $user)
    {
        $user->update($request->validated());

        session()->flash('success', 'Usuário editado com sucesso !');

        return redirect()->route('users.index');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @return Response
     */
    public function destroy(User $user)
    {
        if ($user->id == auth()->user()->id) {
            session()->flash('error', 'Não deve ser possível o usuário se excluir');

            return redirect()->route('users.index');
        }

        $user->delete();

        session()->flash('success', 'Usuário deletado com sucesso !');

        return redirect()->route('users.index');
    }
}
