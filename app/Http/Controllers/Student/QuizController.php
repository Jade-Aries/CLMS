<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\SubmitQuizRequest;
use App\Models\CertificateView;
use App\Models\Enrollment;
use App\Models\LessonCompletion;
use App\Models\Quiz;
use App\Models\QuizSubmission;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class QuizController extends Controller
{
    public function show(Quiz $quiz): Response
    {
        $student = auth()->user();

        // Check if student is enrolled in the course
        $enrollment = Enrollment::where('course_id', $quiz->course_id)
            ->where('student_id', $student->id)
            ->where('status', 'approved')
            ->first();

        if (! $enrollment) {
            abort(403, 'You must be enrolled in this course to take the quiz.');
        }

        $quiz->load(['lesson', 'course']);

        // Check if student has downloaded the certificate for this course
        $certificateDownloaded = CertificateView::where('course_id', $quiz->course_id)
            ->where('student_id', $student->id)
            ->where('downloaded', true)
            ->exists();

        // Check if student has already submitted this quiz
        $submission = QuizSubmission::where('quiz_id', $quiz->id)
            ->where('student_id', $student->id)
            ->first();

        // Add IDs to questions and options for frontend
        $questions = collect($quiz->questions)->map(function ($question, $index) {
            return [
                'id' => $index + 1,
                'text' => $question['text'] ?? '',
                'type' => $question['type'] ?? 'multiple_choice',
                'required' => $question['required'] ?? false,
                'options' => collect($question['options'] ?? [])->map(function ($option, $optIndex) {
                    return [
                        'id' => $optIndex + 1,
                        'text' => $option['text'] ?? '',
                        'is_correct' => $option['is_correct'] ?? false,
                    ];
                })->values()->all(),
            ];
        })->values()->all();

        return Inertia::render('Student/Quiz', [
            'quiz' => [
                'id' => $quiz->id,
                'title' => $quiz->title,
                'description' => $quiz->description,
                'questions' => $questions,
                'time_limit' => $quiz->time_limit,
                'lesson' => [
                    'id' => $quiz->lesson->id,
                    'title' => $quiz->lesson->title,
                ],
                'course' => [
                    'id' => $quiz->course->id,
                    'title' => $quiz->course->title,
                ],
                'created_at' => $quiz->created_at?->format('M d, Y'),
            ],
            'submission' => $submission ? [
                'score' => $submission->score,
                'total_questions' => $submission->total_questions,
                'percentage' => $submission->percentage,
                'submitted_at' => $submission->created_at?->format('M d, Y H:i'),
                'answers' => $submission->answers,
                'is_finalized' => false,
            ] : null,
            'canRetake' => !$certificateDownloaded, // Cannot retake if certificate is downloaded
            'certificateDownloaded' => $certificateDownloaded,
        ]);
    }

    public function submit(SubmitQuizRequest $request, Quiz $quiz): RedirectResponse
    {
        $student = auth()->user();

        // Check if student is enrolled in the course
        $enrollment = Enrollment::where('course_id', $quiz->course_id)
            ->where('student_id', $student->id)
            ->where('status', 'approved')
            ->first();

        if (! $enrollment) {
            abort(403, 'You must be enrolled in this course to take the quiz.');
        }

        // Check if student has downloaded the certificate - if so, prevent submission
        $certificateDownloaded = CertificateView::where('course_id', $quiz->course_id)
            ->where('student_id', $student->id)
            ->where('downloaded', true)
            ->exists();

        if ($certificateDownloaded) {
            abort(403, 'You cannot submit this quiz because you have already downloaded the certificate for this course.');
        }

        // Ensure quiz has necessary data (questions is a JSON attribute, not a relationship)
        $answers = $request->input('answers', []);
        $timeTaken = $request->input('time_taken');

        // Calculate score
        $score = 0;
        $totalQuestions = count($quiz->questions);

        foreach ($quiz->questions as $index => $question) {
            $questionId = $index + 1;
            $selectedOptionIndex = $answers[$questionId] ?? null;

            if ($selectedOptionIndex !== null && isset($question['options'][$selectedOptionIndex])) {
                $selectedOption = $question['options'][$selectedOptionIndex];
                if ($selectedOption['is_correct'] ?? false) {
                    $score++;
                }
            }
        }

        $percentage = $totalQuestions > 0 ? round(($score / $totalQuestions) * 100) : 0;

        // Update or create submission (always allow retakes)
        $existingSubmission = QuizSubmission::where('quiz_id', $quiz->id)
            ->where('student_id', $student->id)
            ->first();
        
        $submissionData = [
            'course_id' => $quiz->course_id,
            'lesson_id' => $quiz->lesson_id,
            'answers' => $answers,
            'score' => $score,
            'total_questions' => $totalQuestions,
            'percentage' => $percentage,
            'time_taken' => $timeTaken,
        ];
        
        // Always allow updates (students can retake anytime)
        if ($existingSubmission) {
            $existingSubmission->update($submissionData);
        } else {
            QuizSubmission::create(array_merge([
                'quiz_id' => $quiz->id,
                'student_id' => $student->id,
            ], $submissionData));
        }

        // Check if all quizzes for this lesson are completed before marking lesson as done
        $allQuizzesForLesson = Quiz::where('lesson_id', $quiz->lesson_id)
            ->pluck('id')
            ->toArray();
        
        $completedQuizzesForLesson = QuizSubmission::where('lesson_id', $quiz->lesson_id)
            ->where('student_id', $student->id)
            ->whereIn('quiz_id', $allQuizzesForLesson)
            ->pluck('quiz_id')
            ->unique()
            ->toArray();
        
        $allQuizzesCompleted = !empty($allQuizzesForLesson) 
            && count($completedQuizzesForLesson) === count($allQuizzesForLesson);

        // Only mark lesson as completed if ALL quizzes are completed
        if ($allQuizzesCompleted) {
        LessonCompletion::updateOrCreate(
            [
                'lesson_id' => $quiz->lesson_id,
                'student_id' => $student->id,
            ],
            [
                'course_id' => $quiz->course_id,
                'completed' => true,
                'completed_at' => now(),
            ]
        );
        } else {
            // If not all quizzes are completed, ensure lesson is not marked as completed
            LessonCompletion::where('lesson_id', $quiz->lesson_id)
                ->where('student_id', $student->id)
                ->update(['completed' => false]);
        }

        return redirect()
            ->route('student.quizzes.show', $quiz)
            ->with('success', 'Quiz submitted successfully!');
    }

    public function finalize(Quiz $quiz): RedirectResponse
    {
        $student = auth()->user();

        // Check if student is enrolled in the course
        $enrollment = Enrollment::where('course_id', $quiz->course_id)
            ->where('student_id', $student->id)
            ->where('status', 'approved')
            ->first();

        if (! $enrollment) {
            abort(403, 'You must be enrolled in this course.');
        }

        // Find the submission
        $submission = QuizSubmission::where('quiz_id', $quiz->id)
            ->where('student_id', $student->id)
            ->first();

        if (! $submission) {
            return redirect()
                ->route('student.quizzes.show', $quiz)
                ->with('error', 'No submission found to finalize.');
        }

        // Finalize the submission
        $submission->update([
            'finalized_at' => now(),
        ]);

        return redirect()
            ->route('student.courses.show', $quiz->course_id)
            ->with('success', 'Quiz finalized. You cannot retake it now.');
    }
}
