<?php

use App\Models\User;

test('admin can view users page', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
        'status' => 'approved',
    ]);

    $student = User::factory()->create([
        'role' => 'student',
        'status' => 'approved',
    ]);

    $teacher = User::factory()->create([
        'role' => 'teacher',
        'status' => 'approved',
    ]);

    $response = $this
        ->actingAs($admin)
        ->get(route('admin.users.index'));

    $response->assertOk();
    $response->assertSee($student->email);
    $response->assertSee($teacher->email);
});


