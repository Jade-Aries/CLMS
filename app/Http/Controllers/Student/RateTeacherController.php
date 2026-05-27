<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\TeacherRating;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RateTeacherController extends Controller
{
    public function index(): Response
    {
        $student = auth()->user();

        // Get unique teachers from approved enrollments
        $teachers = Enrollment::where('student_id', $student->id)
            ->where('status', 'approved')
            ->with(['teacher:id,name,email,avatar', 'course:id,title,image'])
            ->get()
            ->groupBy('teacher_id')
            ->map(function ($enrollments) use ($student) {
                $teacher = $enrollments->first()->teacher;
                $courses = $enrollments->map(function ($enrollment) use ($student, $teacher) {
                    // Get existing rating for this specific course
                    $rating = TeacherRating::where('teacher_id', $teacher->id)
                        ->where('student_id', $student->id)
                        ->where('course_id', $enrollment->course->id)
                        ->first();

                    return [
                        'id' => $enrollment->course->id,
                        'title' => $enrollment->course->title,
                        'image' => $enrollment->course->image ? asset('storage/'.$enrollment->course->image) : null,
                        'rating' => $rating ? $rating->rating : null,
                        'comment' => $rating ? $rating->comment : null,
                        'has_rated' => $rating !== null,
                    ];
                });

                return [
                    'id' => $teacher->id,
                    'name' => $teacher->name,
                    'email' => $teacher->email,
                    'avatar' => $teacher->avatar,
                    'courses' => $courses->values()->all(),
                    'courses_count' => $courses->count(),
                ];
            })
            ->values();

        return Inertia::render('Student/RateTeacher', [
            'teachers' => $teachers,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $student = auth()->user();

        $request->validate([
            'teacher_id' => ['required', 'exists:users,id'],
            'course_id' => ['required', 'exists:courses,id'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        // Verify student is enrolled in this specific course by this teacher
        $enrollment = Enrollment::where('student_id', $student->id)
            ->where('teacher_id', $request->teacher_id)
            ->where('course_id', $request->course_id)
            ->where('status', 'approved')
            ->first();

        if (!$enrollment) {
            return redirect()
                ->back()
                ->withErrors(['course_id' => 'You can only rate teachers for courses you are enrolled in.']);
        }

        // Check if rating already exists for this course
        $existingRating = TeacherRating::where('teacher_id', $request->teacher_id)
            ->where('student_id', $student->id)
            ->where('course_id', $request->course_id)
            ->first();

        if ($existingRating) {
            return redirect()
                ->back()
                ->withErrors(['rating' => 'You have already rated this teacher for this course.']);
        }

        TeacherRating::create([
            'teacher_id' => $request->teacher_id,
            'student_id' => $student->id,
            'course_id' => $request->course_id,
            'rating' => $request->rating,
            'comment' => $request->comment,
        ]);

        return redirect()
            ->route('student.rate-teacher.index')
            ->with('success', 'Rating submitted successfully!');
    }
}
