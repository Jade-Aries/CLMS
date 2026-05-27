<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\TeacherRating;
use Inertia\Inertia;
use Inertia\Response;

class RatingController extends Controller
{
    public function index(): Response
    {
        $teacher = auth()->user();

        // Get all ratings for this teacher, grouped by course
        $ratings = TeacherRating::where('teacher_id', $teacher->id)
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
        $overallAverage = TeacherRating::where('teacher_id', $teacher->id)
            ->avg('rating') ?? 0.0;
        $overallAverage = round($overallAverage, 1);

        $totalRatings = TeacherRating::where('teacher_id', $teacher->id)->count();

        return Inertia::render('Teacher/Ratings', [
            'ratings' => $ratings,
            'overallAverage' => $overallAverage,
            'totalRatings' => $totalRatings,
        ]);
    }
}

