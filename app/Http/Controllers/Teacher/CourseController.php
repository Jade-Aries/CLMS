<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCourseRequest;
use App\Http\Requests\UpdateCourseRequest;
use App\Models\CertificateView;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\QuizSubmission;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class CourseController extends Controller
{
    public function index(): Response
    {
        $teacher = auth()->user();

        $courses = Course::where('teacher_id', $teacher->id)
            ->where('status', 'approved')
            ->with(['lessons' => function ($query) {
                $query->with('quizzes')->orderBy('title');
            }])
            ->with(['enrollments' => function ($query) {
                $query->where('status', 'approved')
                    ->with('student:id,name,email');
            }])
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
                    'max_students' => $course->max_students ?? 30,
                    'lessons_count' => $course->lessons_count,
                    'students_count' => $course->enrollments_count,
                    'enrolled_students' => $course->enrollments->map(function ($enrollment) {
                        return [
                            'id' => $enrollment->id,
                            'student_id' => $enrollment->student_id,
                            'student_name' => $enrollment->student->name,
                            'student_email' => $enrollment->student->email,
                            'enrolled_at' => $enrollment->approved_at?->format('M d, Y'),
                        ];
                    }),
                    'lessons' => $course->lessons->map(function ($lesson) {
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
                            'quizzes' => $lesson->quizzes->map(function ($quiz) {
                                return [
                                    'id' => $quiz->id,
                                    'title' => $quiz->title,
                                    'created_at' => $quiz->created_at?->format('M d, Y'),
                                ];
                            }),
                        ];
                    }),
                    'created_at' => $course->created_at ? $course->created_at->format('M d, Y') : null,
                    'updated_at' => $course->updated_at ? $course->updated_at->format('M d, Y') : null,
                    'finished_at' => $course->finished_at ? $course->finished_at->format('M d, Y') : null,
                ];
            });

        return Inertia::render('Teacher/Courses', [
            'courses' => $courses,
        ]);
    }

    public function pending(): Response
    {
        $teacher = auth()->user();

        $pendingCourses = Course::where('teacher_id', $teacher->id)
            ->where('status', 'pending')
            ->withCount(['lessons', 'enrollments'])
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
                    'max_students' => $course->max_students ?? 30,
                    'lessons_count' => $course->lessons_count,
                    'students_count' => $course->enrollments_count,
                    'created_at' => $course->created_at ? $course->created_at->diffForHumans() : null,
                ];
            });

        return Inertia::render('Teacher/PendingCourses', [
            'pendingCourses' => $pendingCourses,
        ]);
    }

    public function finished(): Response
    {
        $teacher = auth()->user();

        $finishedCourses = Course::where('teacher_id', $teacher->id)
            ->where('status', 'finished')
            ->withCount([
                'lessons',
                'enrollments' => function ($query) {
                    $query->where('status', 'approved');
                },
            ])
            ->latest('finished_at')
            ->get()
            ->map(function ($course) {
                // Get all lessons with quizzes
                $course->load(['lessons.quizzes']);
                $allQuizzes = $course->lessons->flatMap->quizzes;
                $quizIds = $allQuizzes->pluck('id')->toArray();
                
                // Get all enrolled students
                $enrolledStudents = Enrollment::where('course_id', $course->id)
                    ->where('status', 'approved')
                    ->with('student:id,name,email,avatar')
                    ->get();
                
                // Find students who completed the course (all quizzes submitted)
                $completedStudents = [];
                $certificateStudents = [];
                
                foreach ($enrolledStudents as $enrollment) {
                    $student = $enrollment->student;
                    $studentAverage = QuizSubmission::where('course_id', $course->id)
                        ->where('student_id', $student->id)
                        ->avg('percentage');
                    $studentAverage = $studentAverage ? round($studentAverage, 2) : null;
                    
                    // Check if student completed all quizzes
                    if (!empty($quizIds)) {
                        $submittedQuizIds = QuizSubmission::where('course_id', $course->id)
                            ->where('student_id', $student->id)
                            ->whereIn('quiz_id', $quizIds)
                            ->pluck('quiz_id')
                            ->unique()
                            ->toArray();
                        
                        $allQuizzesCompleted = count($submittedQuizIds) === count($quizIds);
                        
                        if ($allQuizzesCompleted) {
                            $completedStudents[] = [
                                'id' => $student->id,
                                'name' => $student->name,
                                'email' => $student->email,
                                'avatar' => $student->avatar,
                                'average_percentage' => $studentAverage,
                            ];
                        }
                    }
                    
                    // Check if student has certificate (downloaded)
                    $hasCertificate = CertificateView::where('course_id', $course->id)
                        ->where('student_id', $student->id)
                        ->where('downloaded', true)
                        ->exists();
                    
                    if ($hasCertificate) {
                        $certificateStudents[] = [
                            'id' => $student->id,
                            'name' => $student->name,
                            'email' => $student->email,
                            'avatar' => $student->avatar,
                            'average_percentage' => $studentAverage,
                        ];
                    }
                }
                
                // Get all approved enrolled students
                $enrolledStudentsList = $enrolledStudents->map(function ($enrollment) {
                    return [
                        'id' => $enrollment->student->id,
                        'name' => $enrollment->student->name,
                        'email' => $enrollment->student->email,
                        'avatar' => $enrollment->student->avatar,
                    ];
                })->values();
                
                // Calculate average percentage for the course across all submissions
                $averagePercentage = QuizSubmission::where('course_id', $course->id)
                    ->avg('percentage');
                
                return [
                    'id' => $course->id,
                    'title' => $course->title,
                    'description' => $course->description,
                    'category' => $course->category,
                    'status' => $course->status,
                    'enrollment_open' => $course->enrollment_open,
                    'image' => $course->image ? asset('storage/'.$course->image) : null,
                    'max_students' => $course->max_students ?? 30,
                    'lessons_count' => $course->lessons_count,
                    'students_count' => $course->enrollments_count,
                    'created_at' => $course->created_at ? $course->created_at->format('M d, Y') : null,
                    'finished_at' => $course->finished_at ? $course->finished_at->format('M d, Y') : null,
                    'completed_students' => $completedStudents,
                    'certificate_students' => $certificateStudents,
                    'enrolled_students' => $enrolledStudentsList,
                    'average_percentage' => $averagePercentage ? round($averagePercentage, 2) : null,
                ];
            });

        return Inertia::render('Teacher/FinishedCourses', [
            'finishedCourses' => $finishedCourses,
        ]);
    }

    public function store(StoreCourseRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['teacher_id'] = auth()->id();
        $data['status'] = 'pending';
        $data['max_students'] = $data['max_students'] ?? 30;

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('courses', 'public');
        }

        Course::create($data);

        return redirect()->route('teacher.dashboard')
            ->with('success', 'Course created successfully! Please wait for admin approval.');
    }

    public function update(UpdateCourseRequest $request, Course $course): RedirectResponse
    {
        if ($course->teacher_id !== $request->user()->id) {
            abort(403);
        }

        if ($course->status === 'finished') {
            return redirect()
                ->back()
                ->with('error', 'Cannot edit a finished course.');
        }

        $data = $request->validated();

        // Don't allow reducing max_students below current approved enrollments
        $currentApprovedCount = $course->enrollments()->where('status', 'approved')->count();
        if (isset($data['max_students']) && $data['max_students'] < $currentApprovedCount) {
            return redirect()
                ->back()
                ->withErrors(['max_students' => "Cannot set max students below current enrollment count ({$currentApprovedCount})."]);
        }

        $course->update($data);

        return redirect()
            ->route('teacher.courses.index')
            ->with('success', 'Course updated successfully.');
    }

    public function unenroll(Course $course, Enrollment $enrollment): RedirectResponse
    {
        if ($course->teacher_id !== auth()->id()) {
            abort(403);
        }

        if ($enrollment->course_id !== $course->id || $enrollment->status !== 'approved') {
            abort(404);
        }

        // Check if student has completed the course
        // A student has completed if they have completed all lessons that have quizzes
        $lessonsWithQuizzes = $course->lessons()->whereHas('quizzes')->pluck('id');
        
        if ($lessonsWithQuizzes->isNotEmpty()) {
            $completedLessons = \App\Models\LessonCompletion::where('course_id', $course->id)
                ->where('student_id', $enrollment->student_id)
                ->where('completed', true)
                ->whereIn('lesson_id', $lessonsWithQuizzes)
                ->count();

            if ($completedLessons === $lessonsWithQuizzes->count()) {
                return redirect()
                    ->back()
                    ->with('error', 'Cannot unenroll a student who has completed the course.');
            }
        }

        $enrollment->delete();

        return redirect()
            ->route('teacher.courses.index')
            ->with('success', 'Student unenrolled successfully.');
    }

    public function destroy(Course $course): RedirectResponse
    {
        if ($course->teacher_id !== auth()->id()) {
            abort(403);
        }

        // Check if any students are enrolled
        $enrollmentCount = $course->enrollments()->count();
        
        if ($enrollmentCount > 0) {
            return redirect()
                ->back()
                ->with('error', 'Cannot delete course. There are ' . $enrollmentCount . ' student(s) enrolled in this course.');
        }

        // Archive the course instead of deleting
        \App\Models\CourseArchive::create([
            'teacher_id' => $course->teacher_id,
            'title' => $course->title,
            'description' => $course->description,
            'category' => $course->category,
            'image' => $course->image,
            'status' => $course->status,
            'max_students' => $course->max_students,
            'finished_at' => $course->finished_at,
            'archived_at' => now(),
        ]);

        $course->delete();

        return redirect()
            ->route('teacher.courses.index')
            ->with('success', 'Course archived successfully.');
    }
}
