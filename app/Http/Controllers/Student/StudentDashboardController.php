<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\CertificateView;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\LessonCompletion;
use App\Models\QuizSubmission;
use Inertia\Inertia;
use Inertia\Response;

class StudentDashboardController extends Controller
{
    public function __invoke(): Response
    {
        $student = auth()->user();

        $availableCourses = $this->getAvailableCourses($student);
        $enrollments = $this->getEnrollments($student);
        $downloadedCertificates = $this->getDownloadedCertificates($student);
        $enrolledCourses = $this->getEnrolledCourses($enrollments, $downloadedCertificates, $student);
        $certificates = $this->getCertificates($student);
        $pendingEnrollments = $this->getPendingEnrollments($student);
        $stats = $this->calculateStats($enrolledCourses, $certificates, $enrollments, $downloadedCertificates);

        return Inertia::render('Student/Dashboard', [
            'availableCourses' => $availableCourses,
            'enrolledCourses' => $enrolledCourses,
            'pendingEnrollments' => $pendingEnrollments,
            'certificates' => $certificates,
            'stats' => $stats,
        ]);
    }

    private function getAvailableCourses($student)
    {
        return Course::where('status', 'approved')
            ->with(['teacher:id,name,email,avatar', 'enrollments' => function ($query) use ($student) {
                $query->where('student_id', $student->id);
            }])
            ->withCount('lessons')
            ->latest()
            ->get()
            ->map(function ($course) {
                $enrollment = $course->enrollments->first();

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
                    'lessons_count' => $course->lessons_count,
                    'enrollment_status' => $enrollment ? $enrollment->status : null,
                    'created_at' => $course->created_at?->format('M d, Y'),
                ];
            });
    }

    private function getEnrollments($student)
    {
        return Enrollment::where('student_id', $student->id)
            ->where('status', 'approved')
            ->with(['course' => function ($query) {
                $query->with(['teacher:id,name,email,avatar'])
                    ->withCount('lessons')
                    ->with(['lessons.quizzes']);
            }])
            ->latest('approved_at')
            ->get();
    }

    private function getDownloadedCertificates($student): array
    {
        return CertificateView::where('student_id', $student->id)
            ->where('downloaded', true)
            ->pluck('course_id')
            ->toArray();
    }

    private function getEnrolledCourses($enrollments, array $downloadedCertificates, $student)
    {
        return $enrollments
            ->filter(function ($enrollment) use ($downloadedCertificates) {
                return ! in_array($enrollment->course_id, $downloadedCertificates);
            })
            ->map(function ($enrollment) use ($student) {
                return $this->mapEnrolledCourse($enrollment, $student);
            });
    }

    private function mapEnrolledCourse($enrollment, $student): array
    {
        $course = $enrollment->course;
        $totalLessons = $course->lessons_count ?? 0;

        $completedLessons = LessonCompletion::where('course_id', $course->id)
            ->where('student_id', $student->id)
            ->where('completed', true)
            ->count();

        $allQuizzes = $course->lessons->flatMap->quizzes;
        $quizIds = $allQuizzes->pluck('id')->toArray();
        $totalQuizzes = count($quizIds);

        $completedQuizzes = ! empty($quizIds) ? QuizSubmission::where('course_id', $course->id)
            ->where('student_id', $student->id)
            ->whereIn('quiz_id', $quizIds)
            ->pluck('quiz_id')
            ->unique()
            ->count() : 0;

        $hasQuizSubmissions = $completedQuizzes > 0;
        $hasStarted = $completedLessons > 0 || $hasQuizSubmissions;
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
    }

    private function getCertificates($student)
    {
        return CertificateView::where('student_id', $student->id)
            ->with(['course:id,title,image,category'])
            ->latest('viewed_at')
            ->get()
            ->map(function ($certView) {
                return [
                    'id' => $certView->id,
                    'course_id' => $certView->course_id,
                    'course_title' => $certView->course->title,
                    'course_image' => $certView->course->image ? asset('storage/'.$certView->course->image) : null,
                    'course_category' => $certView->course->category,
                    'viewed_at' => $certView->viewed_at?->format('M d, Y'),
                    'downloaded_at' => $certView->downloaded_at?->format('M d, Y'),
                    'downloaded' => $certView->downloaded,
                ];
            });
    }

    private function getPendingEnrollments($student)
    {
        return Enrollment::where('student_id', $student->id)
            ->where('status', 'pending')
            ->with(['course:id,title,image'])
            ->latest()
            ->get()
            ->map(function ($enrollment) {
                $course = $enrollment->course;

                return [
                    'id' => $enrollment->id,
                    'course_id' => $course->id,
                    'course_title' => $course->title,
                    'course_image' => $course->image ? asset('storage/'.$course->image) : null,
                    'requested_at' => $enrollment->created_at?->format('M d, Y'),
                ];
            });
    }

    private function calculateStats($enrolledCourses, $certificates, $enrollments, array $downloadedCertificates): array
    {
        $finishedCoursesCount = $enrollments
            ->filter(function ($enrollment) use ($downloadedCertificates) {
                return in_array($enrollment->course_id, $downloadedCertificates);
            })
            ->count();

        return [
            'active_courses' => $enrolledCourses->count(),
            'finished_courses' => $finishedCoursesCount,
            'certificates' => $certificates->count(),
            'avg_progress' => $enrolledCourses->count() > 0
                ? round($enrolledCourses->avg('progress'))
                : 0,
        ];
    }
}
