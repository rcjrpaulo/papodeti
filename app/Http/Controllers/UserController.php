<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\UserUpdateRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $users = User::select('id', 'name', 'email')->get();

        return view('users.index', compact('users'));
    }

    /**
     * The panel does not create users: it goes back to the previous screen.
     */
    public function create(): RedirectResponse
    {
        return back();
    }

    /**
     * The panel does not create users: it goes back to the previous screen.
     */
    public function store(): RedirectResponse
    {
        return back();
    }

    /**
     * Display the specified resource.
     */
    public function show(User $user): View
    {
        return view('users.show', compact('user'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(User $user): View
    {
        return view('users.edit', compact('user'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UserUpdateRequest $request, User $user): RedirectResponse
    {
        $user->update($request->validated());

        return redirect()->route('users.index')->with('success', 'Usuário editado com sucesso !');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $user): RedirectResponse
    {
        if (Gate::denies('delete', $user)) {
            return redirect()->route('users.index')->with('error', 'Não deve ser possível o usuário se excluir');
        }

        $user->delete();

        return redirect()->route('users.index')->with('success', 'Usuário deletado com sucesso !');
    }
}
