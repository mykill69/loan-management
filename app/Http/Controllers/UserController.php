<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index()
    {
        return view('users.index', [
            'users' => User::orderBy('name')->get(),
            'logs' => ActivityLog::with('user')->latest('id')->limit(50)->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'role' => 'required|in:admin,staff',
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);
        $user = User::create(['password' => Hash::make($data['password'])] + $data);
        ActivityLog::record('user.created', $user, "Account created for {$user->name} ({$user->role})");

        return back()->with('success', 'Account created.');
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'role' => 'required|in:admin,staff',
            'is_active' => 'required|boolean',
            'password' => ['nullable', Password::min(8)],
        ]);
        if ($user->is($request->user()) && ($data['role'] !== 'admin' || ! $data['is_active'])) {
            return back()->withErrors(['role' => 'You cannot demote or deactivate your own account.']);
        }
        $user->role = $data['role'];
        $user->is_active = $data['is_active'];
        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }
        $user->save();
        ActivityLog::record('user.updated', $user, "Account {$user->name} updated");

        return back()->with('success', 'Account updated.');
    }
}
