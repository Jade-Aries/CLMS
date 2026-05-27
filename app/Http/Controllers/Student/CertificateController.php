<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\CertificateView;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\QuizSubmission;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class CertificateController extends Controller
{
    public function show(Course $course): Response|RedirectResponse
    {
        $student = auth()->user();

        // Check if student is enrolled and approved
        $enrollment = Enrollment::where('course_id', $course->id)
            ->where('student_id', $student->id)
            ->where('status', 'approved')
            ->first();

        if (! $enrollment) {
            abort(403, 'You must be enrolled in this course to view the certificate.');
        }

        // Check if course is finished
        if ($course->status !== 'finished') {
            return redirect()
                ->route('student.courses.show', $course)
                ->with('error', 'This course is not finished yet. Certificates are only available for finished courses.');
        }

        // Check if student has completed all quizzes
        $course->load(['lessons.quizzes']);
        $allQuizzes = $course->lessons->flatMap->quizzes;
        $quizIds = $allQuizzes->pluck('id')->toArray();

        if (empty($quizIds)) {
            return redirect()
                ->route('student.courses.show', $course)
                ->with('error', 'This course has no quizzes. Certificates require quiz completion.');
        }

        // Get all quiz submissions for this student
        $submissions = QuizSubmission::where('course_id', $course->id)
            ->where('student_id', $student->id)
            ->whereIn('quiz_id', $quizIds)
            ->get();

        // Check if student has submitted all quizzes
        $submittedQuizIds = $submissions->pluck('quiz_id')->toArray();
        $missingQuizzes = array_diff($quizIds, $submittedQuizIds);

        if (! empty($missingQuizzes)) {
            return redirect()
                ->route('student.courses.show', $course)
                ->with('error', 'You must complete all quizzes before receiving a certificate.');
        }

        // Calculate average percentage
        $totalPercentage = $submissions->sum('percentage');
        $averagePercentage = $totalPercentage / $submissions->count();

        // Check if average is at least 75%
        if ($averagePercentage < 75) {
            return redirect()
                ->route('student.courses.show', $course)
                ->with('error', "Your average score is {$averagePercentage}%. You need at least 75% to receive a certificate.");
        }

        // Load teacher information
        $course->load('teacher:id,name');

        // Record certificate view
        CertificateView::updateOrCreate(
            [
                'student_id' => $student->id,
                'course_id' => $course->id,
            ],
            [
                'viewed' => true,
                'viewed_at' => now(),
            ]
        );

        return Inertia::render('Student/Certificate', [
            'student' => $student,
            'course' => $course,
            'teacher' => $course->teacher,
            'average' => round($averagePercentage, 2),
            'completionDate' => now()->toISOString(),
            'appName' => config('app.name', 'CLMS'),
        ]);
    }

    public function downloadPdf(Course $course)
    {
        $student = auth()->user();

        // Verify student has access to this certificate
        $enrollment = Enrollment::where('course_id', $course->id)
            ->where('student_id', $student->id)
            ->where('status', 'approved')
            ->first();

        if (! $enrollment) {
            abort(403, 'You must be enrolled in this course to download the certificate.');
        }

        // Check if course is finished
        if ($course->status !== 'finished') {
            abort(403, 'This course is not finished yet.');
        }

        // Get quiz submissions and calculate average
        $course->load(['lessons.quizzes']);
        $allQuizzes = $course->lessons->flatMap->quizzes;
        $quizIds = $allQuizzes->pluck('id')->toArray();

        $submissions = QuizSubmission::where('course_id', $course->id)
            ->where('student_id', $student->id)
            ->whereIn('quiz_id', $quizIds)
            ->get();

        $totalPercentage = $submissions->sum('percentage');
        $averagePercentage = $totalPercentage / $submissions->count();

        // Load teacher information
        $course->load('teacher:id,name');

        // Record PDF download
        CertificateView::updateOrCreate(
            [
                'student_id' => $student->id,
                'course_id' => $course->id,
            ],
            [
                'viewed' => true,
                'downloaded' => true,
                'viewed_at' => now(),
                'downloaded_at' => now(),
            ]
        );

        // Format completion date
        $completionDate = now();

        // Generate PDF
        $pdf = Pdf::loadView('certificates.pdf', [
            'student' => $student,
            'course' => $course,
            'teacher' => $course->teacher,
            'average' => round($averagePercentage, 2),
            'completionDate' => $completionDate,
            'appName' => config('app.name', 'CLMS'),
        ])->setPaper('a4', 'landscape')
            ->setOption('enable-local-file-access', true)
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('isRemoteEnabled', true);

        $filename = 'Certificate_' . str_replace(' ', '_', $course->title) . '_' . str_replace(' ', '_', $student->name) . '.pdf';

        return $pdf->download($filename);
    }

    public function markAsDone(Course $course)
    {
        $student = auth()->user();

        // Ensure certificate view is recorded
        CertificateView::updateOrCreate(
            [
                'student_id' => $student->id,
                'course_id' => $course->id,
            ],
            [
                'viewed' => true,
                'viewed_at' => now(),
            ]
        );

        // Always return JSON response for AJAX requests
        return response()->json(['success' => true, 'message' => 'Certificate recorded']);
    }
}
