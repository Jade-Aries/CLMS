<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\TeacherRating;
use Inertia\Inertia;
use Inertia\Response;

class TeacherDashboardController extends Controller
{
    public function __invoke(): Response
    {
        $teacher = auth()->user();

        $totalCourses = Course::where('teacher_id', $teacher->id)
            ->where('status', 'approved')
            ->count();
        $activeStudents = Enrollment::where('teacher_id', $teacher->id)
            ->where('status', 'approved')
            ->distinct('student_id')
            ->count('student_id');
        $pendingSubmissions = Course::where('teacher_id', $teacher->id)
            ->where('status', 'pending')
            ->count();
        
        // Calculate average teacher rating
        $avgCourseRating = TeacherRating::where('teacher_id', $teacher->id)
            ->avg('rating') ?? 0.0;
        $avgCourseRating = round($avgCourseRating, 1);

        $courses = Course::where('teacher_id', $teacher->id)
            ->where('status', 'approved')
            ->withCount([
                'lessons',
                'enrollments' => function ($query) {
                    $query->where('status', 'approved');
                },
            ])
            ->latest()
            ->get()
            ->map(function ($course) {
                return [
                    'id' => $course->id,
                    'title' => $course->title,
                    'description' => $course->description,
                    'category' => $course->category,
                    'status' => $course->status,
                    'image' => $course->image ? asset('storage/'.$course->image) : null,
                    'lessons_count' => $course->lessons_count,
                    'students_count' => $course->enrollments_count,
                    'created_at' => $course->created_at ? $course->created_at->diffForHumans() : null,
                ];
            });

        $pendingCourses = Course::where('teacher_id', $teacher->id)
            ->where('status', 'pending')
            ->withCount('lessons')
            ->latest()
            ->get()
            ->map(function ($course) {
                return [
                    'id' => $course->id,
                    'title' => $course->title,
                    'description' => $course->description,
                    'category' => $course->category,
                    'status' => $course->status,
                    'image' => $course->image ? asset('storage/'.$course->image) : null,
                    'lessons_count' => $course->lessons_count,
                    'created_at' => $course->created_at ? $course->created_at->diffForHumans() : null,
                ];
            });

        // Get pending enrollments for teacher's courses
        $pendingEnrollments = Enrollment::where('teacher_id', $teacher->id)
            ->where('status', 'pending')
            ->with(['course:id,title,image', 'student:id,name,email'])
            ->latest()
            ->get()
            ->map(function ($enrollment) {
                return [
                    'id' => $enrollment->id,
                    'course_id' => $enrollment->course_id,
                    'course_title' => $enrollment->course->title,
                    'course_image' => $enrollment->course->image ? asset('storage/'.$enrollment->course->image) : null,
                    'student_name' => $enrollment->student->name,
                    'student_email' => $enrollment->student->email,
                    'requested_at' => $enrollment->created_at ? $enrollment->created_at->diffForHumans() : null,
                    'requested_at_full' => $enrollment->created_at ? $enrollment->created_at->format('M d, Y H:i') : null,
                ];
            });

        return Inertia::render('Teacher/Dashboard', [
            'stats' => [
                'totalCourses' => $totalCourses,
                'activeStudents' => $activeStudents,
                'pendingSubmissions' => $pendingSubmissions,
                'avgCourseRating' => $avgCourseRating,
            ],
            'courses' => $courses,
            'pendingCourses' => $pendingCourses,
            'pendingEnrollments' => $pendingEnrollments,
        ]);
    }
}
