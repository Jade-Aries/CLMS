<?php

namespace App\Http\Controllers;

use App\Models\CertificateView;
use App\Models\Course;
use Inertia\Inertia;
use Inertia\Response;

class PublicCourseController extends Controller
{
    public function __invoke(): Response
    {
        $courses = Course::with(['teacher:id,name,email,avatar'])
            ->whereIn('status', ['approved', 'finished'])
            ->withCount([
                'lessons',
                'enrollments as students_count' => function ($query) {
                    $query->where('status', 'approved');
                },
            ])
            ->latest()
            ->get()
            ->map(function (Course $course) {
                // Get count of students who have downloaded certificates
                $certificateStudentsCount = CertificateView::where('course_id', $course->id)
                    ->where('downloaded', true)
                    ->count();
                
                // Calculate students count excluding certificate holders
                $studentsCountWithoutCertificates = max(0, ($course->students_count ?? 0) - $certificateStudentsCount);
                
                return [
                    'id' => $course->id,
                    'title' => $course->title,
                    'description' => $course->description,
                    'category' => $course->category,
                    'image' => $course->image ? asset('storage/'.$course->image) : null,
                    'lessons_count' => $course->lessons_count ?? 0,
                    'students_count' => $studentsCountWithoutCertificates,
                    'teacher' => [
                        'name' => $course->teacher?->name,
                        'email' => $course->teacher?->email,
                        'avatar' => $course->teacher?->avatar,
                    ],
                    'status' => $course->status,
                    'created_at' => $course->created_at?->format('M d, Y'),
                ];
            });

        return Inertia::render('Public/Courses', [
            'courses' => $courses,
        ]);
    }
}
