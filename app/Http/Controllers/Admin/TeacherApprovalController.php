<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TeacherApprovalController extends Controller
{
    /**
     * Approve a pending teacher.
     */
    public function approve(User $user): RedirectResponse
    {
        if ($user->role !== 'teacher' || $user->status !== 'pending') {
            return redirect()->back()->with('error', 'Invalid user or user is not pending approval.');
        }

        $user->update(['status' => 'approved']);

        return redirect()->back()->with('success', 'Teacher approved successfully.');
    }

    /**
     * Reject a pending teacher.
     */
    public function reject(User $user): RedirectResponse
    {
        if ($user->role !== 'teacher' || $user->status !== 'pending') {
            return redirect()->back()->with('error', 'Invalid user or user is not pending approval.');
        }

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

        return redirect()->back()->with('success', 'Teacher registration rejected and archived.');
    }
}
