<?php

namespace App\Actions\Fortify;

use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;

class RegisteredUserResponse implements RegisterResponseContract
{
    /**
     * Create a new class instance.
     */
    public function __construct(
        protected StatefulGuard $guard
    ) {}

    /**
     * Create an HTTP response that represents the object.
     *
     * @param  Request  $request
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function toResponse($request)
    {
        $user = $this->guard->user();

        // If user is pending (teacher awaiting approval), log them out and redirect to login
        if ($user && $user->status === 'pending') {
            $this->guard->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('status', 'Your account has been created and is pending admin approval. You will be able to log in once an admin approves your account.');
        }

        // Redirect based on user role
        if ($user->role === 'admin') {
            return redirect()->intended(route('dashboard'));
        }

        if ($user->role === 'teacher') {
            return redirect()->intended(route('teacher.dashboard'));
        }

        if ($user->role === 'student') {
            return redirect()->intended(route('student.dashboard'));
        }

        // Non-admin users are redirected to home
        return redirect()->intended(route('home'));
    }
}
