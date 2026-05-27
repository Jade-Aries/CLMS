<?php

use App\Models\User;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('only admins can access the dashboard', function () {
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'approved']);
    $this->actingAs($admin);

    $response = $this->get(route('dashboard'));
    $response->assertStatus(200);
});

test('non-admin users cannot access the dashboard', function () {
    $student = User::factory()->create(['role' => 'student', 'status' => 'approved']);
    $this->actingAs($student);

    $response = $this->get(route('dashboard'));
    $response->assertForbidden();
});

test('teachers cannot access the dashboard', function () {
    $teacher = User::factory()->create(['role' => 'teacher', 'status' => 'approved']);
    $this->actingAs($teacher);

    $response = $this->get(route('dashboard'));
    $response->assertForbidden();
});

