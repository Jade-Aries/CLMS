<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\CertificateView;
use App\Models\Enrollment;
use App\Models\LessonCompletion;
use Inertia\Inertia;
use Inertia\Response;

class FinishedCoursesController extends Controller
{
    public function index(): Response
    {
        $student = auth()->user();

        // Get all enrolled courses where student is approved
        $enrollments = Enrollment::where('student_id', $student->id)
            ->where('status', 'approved')
            ->with(['course' => function ($query) {
                $query->with(['teacher:id,name,email,avatar'])
                    ->withCount('lessons')
                    ->with(['lessons.quizzes']);
            }])
            ->latest('approved_at')
            ->get();

        // Get all courses where certificate has been downloaded
        $downloadedCertificates = CertificateView::where('student_id', $student->id)
            ->where('downloaded', true)
            ->pluck('course_id')
            ->toArray();

        // Filter to include only courses where student has downloaded the certificate
        $finishedCourses = $enrollments
            ->filter(function ($enrollment) use ($downloadedCertificates) {
                $course = $enrollment->course;

                // Only include if certificate has been downloaded
                return in_array($course->id, $downloadedCertificates);
            })
            ->map(function ($enrollment) use ($student) {
                $course = $enrollment->course;
                $totalLessons = $course->lessons_count ?? 0;

                // Count completed lessons for this student in this course
                $completedLessons = LessonCompletion::where('course_id', $course->id)
                    ->where('student_id', $student->id)
                    ->where('completed', true)
                    ->count();

                $progress = $totalLessons > 0 ? round(($completedLessons / $totalLessons) * 100) : 0;

                return [
                    'id' => $course->id,
                    'title' => $course->title,
                    'description' => $course->description,
                    'category' => $course->category,
                    'image' => $course->image ? asset('storage/'.$course->image) : null,
                    'teacher' => $course->teacher ? [
                        'id' => $course->teacher->id,
                        'name' => $course->teacher->name,
                        'email' => $course->teacher->email,
                        'avatar' => $course->teacher->avatar,
                    ] : null,
                    'lessons_count' => $totalLessons,
                    'completed_lessons' => $completedLessons,
                    'progress' => $progress,
                    'finished_at' => $course->finished_at ? $course->finished_at->format('M d, Y') : null,
                    'enrolled_at' => $enrollment->approved_at?->format('M d, Y'),
                ];
            })
            ->values(); // Reset array keys

        return Inertia::render('Student/FinishedCourses', [
            'finishedCourses' => $finishedCourses,
        ]);
    }
}
