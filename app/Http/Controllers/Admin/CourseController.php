<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use Inertia\Inertia;
use Inertia\Response;

class CourseController extends Controller
{
    public function index(): Response
    {
        $courses = Course::with([
            'teacher:id,name,email,avatar',
            'lessons' => function ($query) {
                $query->orderBy('title');
            },
        ])
            ->withCount([
                'lessons',
                'enrollments' => function ($query) {
                    $query->where('status', 'approved');
                },
            ])
            ->latest()
            ->get()
            ->map(function (Course $course) {
                return [
                    'id' => $course->id,
                    'title' => $course->title,
                    'description' => $course->description,
                    'category' => $course->category,
                    'image' => $course->image ? asset('storage/'.$course->image) : null,
                    'status' => $course->status,
                    'teacher' => $course->teacher ? [
                        'name' => $course->teacher->name,
                        'email' => $course->teacher->email,
                        'avatar' => $course->teacher->avatar,
                    ] : null,
                    'lessons_count' => $course->lessons_count,
                    'students_count' => $course->enrollments_count,
                    'lessons' => $course->lessons->map(function ($lesson) {
                        return [
                            'id' => $lesson->id,
                            'title' => $lesson->title,
                            'created_at' => $lesson->created_at?->format('M d, Y'),
                        ];
                    }),
                    'created_at' => $course->created_at ? $course->created_at->diffForHumans() : null,
                    'created_at_full' => $course->created_at ? $course->created_at->toDateTimeString() : null,
                ];
            })
            ->values();

        $approvedCount = $courses->where('status', 'approved')->count();
        $pendingCount = $courses->where('status', 'pending')->count();
        $categories = $courses->pluck('category')->unique()->values()->toArray();

        return Inertia::render('Admin/Courses', [
            'courses' => $courses,
            'approvedCount' => $approvedCount,
            'pendingCount' => $pendingCount,
            'categories' => $categories,
        ]);
    }
}
