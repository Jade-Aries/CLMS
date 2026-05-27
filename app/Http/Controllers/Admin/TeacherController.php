<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTeacherRequest;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\TeacherRating;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class TeacherController extends Controller
{
    public function index(): Response
    {
        $teachers = User::query()
            ->where('role', 'teacher')
            ->orderBy('name')
            ->get()
            ->map(function (User $user) {
                $coursesCount = Course::where('teacher_id', $user->id)
                    ->where('status', 'approved')
                    ->count();

                // Count distinct students enrolled in this teacher's approved courses
                $studentsCount = Enrollment::where('teacher_id', $user->id)
                    ->where('status', 'approved')
                    ->distinct('student_id')
                    ->count('student_id');

                // Calculate average rating
                $avgRating = TeacherRating::where('teacher_id', $user->id)
                    ->avg('rating') ?? 0.0;
                $avgRating = round($avgRating, 1);
                $totalRatings = TeacherRating::where('teacher_id', $user->id)->count();

                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'username' => $user->username,
                    'avatar' => $user->avatar,
                    'status' => $user->status,
                    'role' => $user->role,
                    'first_name' => $user->first_name,
                    'last_name' => $user->last_name,
                    'created_at' => $user->created_at?->toDateTimeString(),
                    'created_at_human' => $user->created_at?->diffForHumans(),
                    'courses_count' => $coursesCount,
                    'students_count' => $studentsCount,
                    'avg_rating' => $avgRating,
                    'total_ratings' => $totalRatings,
                ];
            })
            ->values();

        return Inertia::render('Admin/Teachers', [
            'teachers' => $teachers,
        ]);
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('admin.teachers.index');
    }

    public function store(StoreTeacherRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $teacher = User::create([
            'name' => trim(($data['first_name'] ?? '').' '.($data['last_name'] ?? '')),
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'username' => $data['username'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => 'teacher',
            'status' => 'approved',
        ]);

        return redirect()
            ->route('admin.teachers.index')
            ->with('status', 'Teacher account created successfully.');
    }

    public function show(User $user): Response
    {
        abort_unless($user->role === 'teacher', 404);

        // Get ratings grouped by course
        $ratings = TeacherRating::where('teacher_id', $user->id)
            ->with(['course:id,title,image'])
            ->latest()
            ->get()
            ->groupBy('course_id')
            ->map(function ($courseRatings, $courseId) {
                $course = $courseRatings->first()->course;
                $ratingsList = $courseRatings->map(function ($rating, $index) {
                    return [
                        'id' => $rating->id,
                        'rating' => $rating->rating,
                        'comment' => $rating->comment,
                        'student_name' => 'Student ' . ($index + 1), // Anonymize student name
                        'rated_at' => $rating->created_at?->format('M d, Y H:i'),
                    ];
                })->values();

                $averageRating = $courseRatings->avg('rating');
                $totalRatings = $courseRatings->count();

                return [
                    'course_id' => $course->id,
                    'course_title' => $course->title,
                    'course_image' => $course->image ? asset('storage/'.$course->image) : null,
                    'average_rating' => round($averageRating, 1),
                    'total_ratings' => $totalRatings,
                    'ratings' => $ratingsList,
                ];
            })
            ->values();

        // Calculate overall average rating
        $overallAverage = TeacherRating::where('teacher_id', $user->id)
            ->avg('rating') ?? 0.0;
        $overallAverage = round($overallAverage, 1);

        $totalRatings = TeacherRating::where('teacher_id', $user->id)->count();

        return Inertia::render('Admin/TeacherProfile', [
            'teacher' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'status' => $user->status,
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'username' => $user->username,
                'avatar' => $user->avatar,
                'created_at' => $user->created_at?->toDateTimeString(),
            ],
            'ratings' => $ratings,
            'overallAverage' => $overallAverage,
            'totalRatings' => $totalRatings,
        ]);
    }
}
