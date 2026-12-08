<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index()
    {
        return view('users.index', ['users' => User::orderByDesc('is_active')->orderBy('name')->get()]);
    }

    public function create()
    {
        return view('users.form', ['user' => null, 'permissions' => User::PERMISSIONS]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, null);
        $data['permissions'] = $data['role'] === 'admin' ? null : array_values($data['permissions'] ?? []);

        $user = User::create($data);

        return redirect()->route('users.index')->with('success', "{$user->name} can now sign in.");
    }

    public function edit(User $user)
    {
        return view('users.form', ['user' => $user, 'permissions' => User::PERMISSIONS]);
    }

    public function update(Request $request, User $user)
    {
        $data = $this->validated($request, $user);

        $isSelf = $request->user()->id === $user->id;
        if ($isSelf && ($data['role'] !== 'admin' || ! $data['is_active'])) {
            return back()->withInput()->withErrors(['role' => 'You cannot remove your own administrator access or deactivate yourself.']);
        }

        $losesAdmin = $user->isAdmin() && $user->is_active && ($data['role'] !== 'admin' || ! $data['is_active']);
        if ($losesAdmin && User::where('role', 'admin')->where('is_active', true)->where('id', '!=', $user->id)->doesntExist()) {
            return back()->withInput()->withErrors(['role' => 'At least one active administrator is required.']);
        }

        $data['permissions'] = $data['role'] === 'admin' ? null : array_values($data['permissions'] ?? []);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $user->update($data);

        return redirect()->route('users.index')->with('success', 'User updated.');
    }

    private function validated(Request $request, ?User $user): array
    {
        $request->merge(['is_active' => $request->boolean('is_active')]);

        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user?->id)],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', 'in:admin,staff'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['in:' . implode(',', array_keys(User::PERMISSIONS))],
            'is_active' => ['boolean'],
        ]);
    }
}
