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

class CourseController extends Controller
{
    public function show(Course $course): Response
    {
        $student = auth()->user();

        // Check if student is enrolled (approved or pending)
        $enrollment = Enrollment::where('course_id', $course->id)
            ->where('student_id', $student->id)
            ->first();

        if (! $enrollment) {
            abort(403, 'You must be enrolled in this course to view it.');
        }

        $isPending = $enrollment->status === 'pending';

        $course->load([
            'teacher:id,name,email,avatar',
            'lessons' => function ($query) {
                $query->orderBy('title');
            },
            'lessons.quizzes' => function ($query) {
                $query->orderBy('title');
            },
        ]);

        // Get lesson completions for this student
        $lessonCompletions = LessonCompletion::where('course_id', $course->id)
            ->where('student_id', $student->id)
            ->where('completed', true)
            ->pluck('lesson_id')
            ->toArray();

        // Get quiz submissions for this student
        $quizSubmissions = QuizSubmission::where('course_id', $course->id)
            ->where('student_id', $student->id)
            ->get()
            ->keyBy('quiz_id');

        // Calculate average score for all completed quizzes
        $allQuizzes = $course->lessons->flatMap->quizzes;
        $quizIds = $allQuizzes->pluck('id')->toArray();
        $averagePercentage = null;
        $allQuizzesCompleted = false;
        
        if (!empty($quizIds)) {
            $submittedQuizIds = $quizSubmissions->pluck('quiz_id')->toArray();
            $missingQuizzes = array_diff($quizIds, $submittedQuizIds);
            
            if (empty($missingQuizzes) && $quizSubmissions->count() > 0) {
                $allQuizzesCompleted = true;
                $totalPercentage = $quizSubmissions->sum('percentage');
                $averagePercentage = round($totalPercentage / $quizSubmissions->count(), 2);
            }
        }
        
        // Check certificate eligibility
        $canPrintCertificate = false;
        $certificateMessage = null;
        
        if ($course->status === 'finished') {
            if ($allQuizzesCompleted) {
                if ($averagePercentage >= 75) {
                    $canPrintCertificate = true;
                } else {
                    $certificateMessage = "Your average score is {$averagePercentage}%. You need at least 75% to receive a certificate.";
                }
            } else {
                $certificateMessage = 'You must complete all quizzes before receiving a certificate.';
            }
        } else {
            $certificateMessage = 'This course is not finished yet. Certificates are only available for finished courses.';
        }

        // Check if certificate has been downloaded (course is complete)
        $isComplete = CertificateView::where('student_id', $student->id)
            ->where('course_id', $course->id)
            ->where('downloaded', true)
            ->exists();

        return Inertia::render('Student/Course', [
            'course' => [
                'id' => $course->id,
                'title' => $course->title,
                'description' => $course->description,
                'category' => $course->category,
                'status' => $course->status,
                'image' => $course->image ? asset('storage/'.$course->image) : null,
                'teacher' => $course->teacher ? [
                    'id' => $course->teacher->id,
                    'name' => $course->teacher->name,
                    'email' => $course->teacher->email,
                    'avatar' => $course->teacher->avatar,
                ] : null,
                'enrollmentStatus' => $enrollment->status,
                'isPending' => $isPending,
                'canPrintCertificate' => $canPrintCertificate,
                'certificateMessage' => $certificateMessage,
                'averagePercentage' => $averagePercentage,
                'allQuizzesCompleted' => $allQuizzesCompleted,
                'isComplete' => $isComplete,
                'lessons' => $course->lessons->map(function ($lesson) use ($lessonCompletions, $quizSubmissions) {
                    $isCompleted = in_array($lesson->id, $lessonCompletions);

                    return [
                        'id' => $lesson->id,
                        'title' => $lesson->title,
                        'description' => $lesson->description,
                        'has_video' => (bool) $lesson->video_path,
                        'has_module' => (bool) $lesson->module_path,
                        'video_url' => $lesson->video_path ? asset('storage/'.$lesson->video_path) : null,
                        'module_url' => $lesson->module_path ? asset('storage/'.$lesson->module_path) : null,
                        'video_name' => $lesson->video_path ? basename($lesson->video_path) : null,
                        'module_name' => $lesson->module_path ? basename($lesson->module_path) : null,
                        'is_published' => $lesson->is_published,
                        'created_at' => $lesson->created_at?->format('M d, Y'),
                        'is_completed' => $isCompleted,
                        'quizzes' => $lesson->quizzes->map(function ($quiz) use ($quizSubmissions) {
                            $submission = $quizSubmissions->get($quiz->id);

                            return [
                                'id' => $quiz->id,
                                'title' => $quiz->title,
                                'description' => $quiz->description,
                                'time_limit' => $quiz->time_limit,
                                'created_at' => $quiz->created_at?->format('M d, Y'),
                                'submission' => $submission ? [
                                    'score' => $submission->score,
                                    'total_questions' => $submission->total_questions,
                                    'percentage' => $submission->percentage,
                                ] : null,
                            ];
                        }),
                    ];
                }),
                'created_at' => $course->created_at?->format('M d, Y'),
            ],
        ]);
    }
}
