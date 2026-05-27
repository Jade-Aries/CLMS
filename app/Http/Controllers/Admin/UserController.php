<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(): Response
    {
        $users = User::query()
            ->whereIn('role', ['student', 'teacher'])
            ->orderBy('name')
            ->get()
            ->map(function (User $user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'username' => $user->username,
                    'avatar' => $user->avatar,
                    'role' => $user->role,
                    'status' => $user->status,
                    'first_name' => $user->first_name,
                    'last_name' => $user->last_name,
                    'created_at' => $user->created_at?->toDateTimeString(),
                    'created_at_human' => $user->created_at?->diffForHumans(),
                ];
            })
            ->values();

        return Inertia::render('Admin/Users', [
            'users' => $users,
        ]);
    }

    public function destroy(User $user): \Illuminate\Http\RedirectResponse
    {
        // Archive the user instead of deleting
        \App\Models\UserArchive::create([
            'name' => $user->name,
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'username' => $user->username,
            'role' => $user->role,
            'status' => $user->status,
            'email' => $user->email,
            'email_verified_at' => $user->email_verified_at,
            'password' => $user->password,
            'two_factor_secret' => $user->two_factor_secret,
            'two_factor_recovery_codes' => $user->two_factor_recovery_codes,
            'two_factor_confirmed_at' => $user->two_factor_confirmed_at,
            'remember_token' => $user->remember_token,
            'archived_at' => now(),
        ]);

        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'User archived successfully.');
    }
}


