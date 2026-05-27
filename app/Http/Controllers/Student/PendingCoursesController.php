<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use Inertia\Inertia;
use Inertia\Response;

class PendingCoursesController extends Controller
{
    public function index(): Response
    {
        $student = auth()->user();

        $pendingEnrollments = Enrollment::where('student_id', $student->id)
            ->where('status', 'pending')
            ->with(['course' => function ($query) {
                $query->with(['teacher:id,name,email,avatar'])
                    ->withCount('lessons');
            }])
            ->latest()
            ->get()
            ->map(function ($enrollment) {
                $course = $enrollment->course;

                return [
                    'id' => $enrollment->id,
                    'course_id' => $course->id,
                    'course_title' => $course->title,
                    'course_description' => $course->description,
                    'course_category' => $course->category,
                    'course_image' => $course->image ? asset('storage/'.$course->image) : null,
                    'teacher' => $course->teacher ? [
                        'id' => $course->teacher->id,
                        'name' => $course->teacher->name,
                        'email' => $course->teacher->email,
                        'avatar' => $course->teacher->avatar,
                    ] : null,
                    'lessons_count' => $course->lessons_count,
                    'requested_at' => $enrollment->created_at?->format('M d, Y'),
                ];
            });

        return Inertia::render('Student/PendingCourses', [
            'pendingEnrollments' => $pendingEnrollments,
        ]);
    }
}

