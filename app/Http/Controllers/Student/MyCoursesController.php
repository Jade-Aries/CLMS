<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\CertificateView;
use App\Models\Enrollment;
use App\Models\LessonCompletion;
use App\Models\QuizSubmission;
use Inertia\Inertia;
use Inertia\Response;

class MyCoursesController extends Controller
{
    public function index(): Response
    {
        $student = auth()->user();

        // Get all enrolled courses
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

        // Filter out courses where certificate has been downloaded
        $enrolledCourses = $enrollments
            ->filter(function ($enrollment) use ($downloadedCertificates) {
                return !in_array($enrollment->course_id, $downloadedCertificates);
            })
            ->map(function ($enrollment) use ($student) {
                $course = $enrollment->course;
                $totalLessons = $course->lessons_count ?? 0;
                
                // Count completed lessons for this student in this course
                $completedLessons = LessonCompletion::where('course_id', $course->id)
                    ->where('student_id', $student->id)
                    ->where('completed', true)
                    ->count();
                
                // Get all quizzes for this course
                $allQuizzes = $course->lessons->flatMap->quizzes;
                $quizIds = $allQuizzes->pluck('id')->toArray();
                $totalQuizzes = count($quizIds);
                
                // Count completed quizzes (quizzes the student has submitted)
                // Since there's a unique constraint on quiz_id + student_id, we can count distinct quiz_ids
                $completedQuizzes = ! empty($quizIds) ? QuizSubmission::where('course_id', $course->id)
                    ->where('student_id', $student->id)
                    ->whereIn('quiz_id', $quizIds)
                    ->pluck('quiz_id')
                    ->unique()
                    ->count() : 0;
                
                $hasQuizSubmissions = $completedQuizzes > 0;
                
                // Student has started if they have completed lessons OR submitted quizzes
                $hasStarted = $completedLessons > 0 || $hasQuizSubmissions;

                // Student can drop course if they haven't made any progress
                $canDrop = $completedLessons === 0 && ! $hasQuizSubmissions;
                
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
                    'quizzes_count' => $totalQuizzes,
                    'completed_quizzes' => $completedQuizzes,
                    'progress' => $progress,
                    'has_started' => $hasStarted,
                    'can_drop' => $canDrop,
                    'enrolled_at' => $enrollment->approved_at?->format('M d, Y'),
                ];
            });

        return Inertia::render('Student/MyCourses', [
            'enrolledCourses' => $enrolledCourses,
        ]);
    }
}

