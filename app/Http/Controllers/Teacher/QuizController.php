<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreQuizRequest;
use App\Http\Requests\UpdateQuizRequest;
use App\Models\Lesson;
use App\Models\Quiz;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class QuizController extends Controller
{
    public function store(StoreQuizRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $lesson = Lesson::findOrFail($data['lesson_id']);

        if ($lesson->teacher_id !== $request->user()->id) {
            abort(403);
        }

        if ($lesson->course->status === 'finished') {
            return redirect()
                ->back()
                ->with('error', 'Cannot add quiz to a finished course.');
        }

        $quiz = Quiz::create([
            'lesson_id' => $data['lesson_id'],
            'course_id' => $lesson->course_id,
            'teacher_id' => $request->user()->id,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'questions' => $data['questions'],
            'time_limit' => $data['time_limit'] ?? null,
            'is_published' => false,
        ]);

        return redirect()
            ->route('teacher.courses.index')
            ->with('success', 'Quiz created successfully.');
    }

    public function show(Quiz $quiz): Response
    {
        if ($quiz->teacher_id !== auth()->id()) {
            abort(403);
        }

        $quiz->load(['lesson', 'course']);

        $submissions = $quiz->submissions()
            ->with('student:id,name,email')
            ->latest()
            ->get()
            ->map(function ($submission) {
                return [
                    'id' => $submission->id,
                    'student' => [
                        'id' => $submission->student->id,
                        'name' => $submission->student->name,
                        'email' => $submission->student->email,
                    ],
                    'score' => $submission->score,
                    'total_questions' => $submission->total_questions,
                    'percentage' => $submission->percentage,
                    'time_taken' => $submission->time_taken,
                    'submitted_at' => $submission->created_at?->format('M d, Y H:i'),
                ];
            });

        return Inertia::render('Teacher/Quiz', [
            'quiz' => [
                'id' => $quiz->id,
                'title' => $quiz->title,
                'description' => $quiz->description,
                'questions' => $quiz->questions,
                'time_limit' => $quiz->time_limit,
                'is_published' => $quiz->is_published,
                'lesson' => [
                    'id' => $quiz->lesson->id,
                    'title' => $quiz->lesson->title,
                ],
                'course' => [
                    'id' => $quiz->course->id,
                    'title' => $quiz->course->title,
                    'status' => $quiz->course->status,
                ],
                'created_at' => $quiz->created_at?->format('M d, Y'),
            ],
            'submissions' => $submissions,
        ]);
    }

    public function update(UpdateQuizRequest $request, Quiz $quiz): RedirectResponse
    {
        if ($quiz->teacher_id !== $request->user()->id) {
            abort(403);
        }

        if ($quiz->course->status === 'finished') {
            return redirect()
                ->back()
                ->with('error', 'Cannot edit quiz in a finished course.');
        }

        $data = $request->validated();

        $quiz->update([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'questions' => $data['questions'],
            'time_limit' => $data['time_limit'] ?? null,
        ]);

        return redirect()
            ->route('teacher.quizzes.show', $quiz)
            ->with('success', 'Quiz updated successfully.');
    }
}
