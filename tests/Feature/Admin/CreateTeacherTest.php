<?php

use App\Models\User;

use function Pest\Laravel\actingAs;

test('admin create teacher url redirects to index', function () {
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'approved']);

    actingAs($admin);

    $response = $this->get('/admin/teachers/create');

    $response->assertRedirect('/admin/teachers');
});

test('admin can create teacher account', function () {
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'approved']);

    actingAs($admin);

    $response = $this->post('/admin/teachers', [
        'first_name' => 'Teacher',
        'last_name' => 'One',
        'username' => 'teacher-one',
        'email' => 'teacher1@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertRedirect();

    $teacher = User::where('email', 'teacher1@example.com')->firstOrFail();

    expect($teacher->role)->toBe('teacher');
    expect($teacher->status)->toBe('approved');
});

test('non admin cannot access create teacher', function () {
    $student = User::factory()->create(['role' => 'student', 'status' => 'approved']);

    actingAs($student);

    $response = $this->get('/admin/teachers/create');

    $response->assertForbidden();
});


