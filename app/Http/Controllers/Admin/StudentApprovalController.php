<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

class StudentApprovalController extends Controller
{
    public function approve(User $user): RedirectResponse
    {
        if ($user->role !== 'student') {
            return redirect()
                ->back()
                ->with('status', 'Only student accounts can be approved from this action.');
        }

        $user->update([
            'status' => 'approved',
        ]);

        return redirect()
            ->back()
            ->with('status', 'Student account approved successfully.');
    }
}


