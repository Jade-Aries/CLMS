<?php

use App\Models\User;

test('admin can approve pending student', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
        'status' => 'approved',
    ]);

    $student = User::factory()->create([
        'role' => 'student',
        'status' => 'pending',
    ]);

    $response = $this
        ->actingAs($admin)
        ->post(route('admin.students.approve', $student));

    $response->assertRedirect();

    expect($student->fresh()->status)->toBe('approved');
});



