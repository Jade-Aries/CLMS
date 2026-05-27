<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEnrollmentRequest;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\LessonCompletion;
use App\Models\QuizSubmission;
use Illuminate\Http\RedirectResponse;

class EnrollmentController extends Controller
{
    public function store(StoreEnrollmentRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $course = Course::findOrFail($data['course_id']);

        // Check if course has reached the max student limit
        $maxStudents = $course->max_students ?? 30;
        $approvedEnrollmentsCount = Enrollment::where('course_id', $course->id)
            ->where('status', 'approved')
            ->count();

        if ($approvedEnrollmentsCount >= $maxStudents) {
            return redirect()
                ->back()
                ->withErrors(['course_id' => "This course has reached its maximum capacity of {$maxStudents} students."]);
        }

        Enrollment::create([
            'course_id' => $course->id,
            'student_id' => $request->user()->id,
            'teacher_id' => $course->teacher_id,
            'status' => 'pending',
        ]);

        return redirect()
            ->route('student.dashboard')
            ->with('success', 'Enrollment request submitted. Please wait for teacher approval.');
    }

    public function drop(Course $course): RedirectResponse
    {
        $student = auth()->user();

        // Find the enrollment
        $enrollment = Enrollment::where('course_id', $course->id)
            ->where('student_id', $student->id)
            ->where('status', 'approved')
            ->first();

        if (! $enrollment) {
            return redirect()
                ->route('student.dashboard')
                ->withErrors(['error' => 'You are not enrolled in this course.']);
        }

        // Check if student has made any progress
        $completedLessons = LessonCompletion::where('course_id', $course->id)
            ->where('student_id', $student->id)
            ->where('completed', true)
            ->count();

        $course->load(['lessons.quizzes']);
        $allQuizzes = $course->lessons->flatMap->quizzes;
        $quizIds = $allQuizzes->pluck('id')->toArray();
        $hasQuizSubmissions = ! empty($quizIds) && QuizSubmission::where('course_id', $course->id)
            ->where('student_id', $student->id)
            ->whereIn('quiz_id', $quizIds)
            ->exists();

        // Only allow dropping if student has no progress
        if ($completedLessons > 0 || $hasQuizSubmissions) {
            return redirect()
                ->route('student.dashboard')
                ->withErrors(['error' => 'You cannot drop this course because you have already made progress.']);
        }

        // Delete the enrollment
        $enrollment->delete();

        return redirect()
            ->route('student.dashboard')
            ->with('success', 'Course dropped successfully.');
    }
}
