<?php

use App\Models\User;

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertStatus(200);
});

test('new users can register', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'first_name' => 'Test',
        'last_name' => 'User',
        'username' => 'test-user',
    ]);

    $this->assertGuest();
    $response->assertRedirect(route('login', absolute: false));
});

test('public registrations are created as pending students', function () {
    $response = $this->post(route('register.store'), [
        'first_name' => 'Student',
        'last_name' => 'Example',
        'email' => 'student@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'username' => 'student-example',
    ]);

    $this->assertGuest();
    $response->assertRedirect(route('login', absolute: false));

    $user = User::where('email', 'student@example.com')->firstOrFail();
    expect($user->role)->toBe('student');
    expect($user->status)->toBe('pending');
});