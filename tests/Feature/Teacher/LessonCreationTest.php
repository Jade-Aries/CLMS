<?php

use App\Models\Course;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\actingAs;

test('teacher can create a lesson with a video upload', function () {
    Storage::fake('public');

    $teacher = User::factory()->create([
        'role' => 'teacher',
        'status' => 'approved',
    ]);

    $course = Course::create([
        'teacher_id' => $teacher->id,
        'title' => 'Climate Basics',
        'description' => 'Intro course',
        'category' => 'Climate Science',
        'status' => 'approved',
    ]);

    actingAs($teacher);

    $response = $this->post(route('teacher.courses.lessons.store', $course), [
        'course_id' => $course->id,
        'title' => 'Lesson One',
        'description' => 'Overview of the climate system.',
        'video' => UploadedFile::fake()->create('lesson.mp4', 1024, 'video/mp4'),
        'publish_immediately' => true,
    ]);

    $response->assertRedirect(route('teacher.courses.index'));

    $lesson = $course->fresh()->lessons()->first();

    expect($lesson)->not->toBeNull();
    expect($lesson->title)->toBe('Lesson One');
    expect($lesson->video_path)->not->toBeNull();
    expect(Storage::disk('public')->exists($lesson->video_path))->toBeTrue();
    expect($lesson->module_path)->toBeNull();
    expect($lesson->is_published)->toBeTrue();
});

test('lesson requires a video or module upload', function () {
    $teacher = User::factory()->create([
        'role' => 'teacher',
        'status' => 'approved',
    ]);

    $course = Course::create([
        'teacher_id' => $teacher->id,
        'title' => 'Energy Systems',
        'description' => 'Course description',
        'category' => 'Renewable Energy',
        'status' => 'approved',
    ]);

    actingAs($teacher);

    $response = $this->post(route('teacher.courses.lessons.store', $course), [
        'course_id' => $course->id,
        'title' => 'Lesson without files',
        'description' => 'Students need materials.',
    ]);

    $response->assertInvalid(['video', 'module']);
});

