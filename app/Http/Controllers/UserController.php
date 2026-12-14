<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\UserManagementService;

class UserController extends Controller
{
    public function __construct(private readonly UserManagementService $users) {}
    public function index()
    {
        $users = Auth::user()->isManager()
            ? User::where('role', User::ROLE_CLIENT)->orderBy('name')->paginate(30)->withQueryString()
            : User::orderBy('name')->paginate(30)->withQueryString();

        return view('users.index', compact('users'));
    }

    public function create()
    {
        $roles = Role::query()->when(Auth::user()->isManager(), fn($q) => $q->where('slug','client'))->get();
        return view('users.create', compact('roles'));
    }

    public function store(Request $request)
    {
        $allowedRoles = Role::query()->when(Auth::user()->isManager(), fn($q) => $q->where('slug','client'))->pluck('slug')->all();
        $roleRule = ['required', 'in:'.implode(',', $allowedRoles)];

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users',
            'password' => 'required|min:6|confirmed',
            'role' => $roleRule,
        ]);

        $this->users->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => $validated['role'],
        ]);

        return redirect()->route('users.index')
            ->with('success', 'Пользователь успешно создан');
    }

    public function edit(User $user)
    {
        $roles = \App\Models\Role::query()->when(Auth::user()->isManager(), fn($q) => $q->where('slug','client'))->get();
        if (Auth::user()->isAdmin()) {
            return view('users.edit', compact('user','roles'));
        }
        
        if (Auth::user()->isManager() && $user->isClient()) {
            return view('users.edit', compact('user','roles'));
        }
        
        abort(403, 'У вас нет прав для редактирования этого пользователя');
    }

    public function update(Request $request, User $user)
    {
        if (Auth::user()->isManager()) {
            abort_unless($user->isClient(), 403, 'Менеджер может редактировать только учётные записи клиентов');
        }

        $allowedRoles = Role::query()->when(Auth::user()->isManager(), fn($q) => $q->where('slug','client'))->pluck('slug')->all();
        $roleRule = ['required', 'in:'.implode(',', $allowedRoles)];

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'role' => $roleRule,
        ]);

        $this->users->update($user, $validated);

        return redirect()->route('users.index')
            ->with('success', 'Пользователь успешно обновлен');
    }

    public function destroy(User $user)
    {
        if ($user->id === Auth::id()) {
            return redirect()->route('users.index')
                ->with('error', 'Вы не можете удалить самого себя');
        }

        if (Auth::user()->isManager()) {
            if (! $user->isClient()) {
                return redirect()->route('users.index')
                    ->with('error', 'Менеджер может удалять только учётные записи клиентов');
            }
        }

        $this->users->archive($user);

        return redirect()->route('users.index')
            ->with('success', 'Пользователь успешно удален');
    }
}