<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\CertificateView;
use App\Models\Course;
use Inertia\Inertia;
use Inertia\Response;

class EnrollController extends Controller
{
    public function index(): Response
    {
        $student = auth()->user();

        // Get all approved courses that the student hasn't enrolled in
        $availableCourses = Course::where(function ($query) {
                $query->where('status', 'approved')
                    ->orWhere(function ($q) {
                        $q->where('status', 'finished')
                            ->where('enrollment_open', true);
                    });
            })
            ->where('enrollment_open', true)
            ->with(['teacher:id,name,email,avatar'])
            ->withCount('lessons')
            ->withCount([
                'enrollments' => function ($query) {
                    $query->where('status', 'approved');
                },
            ])
            ->whereDoesntHave('enrollments', function ($query) use ($student) {
                $query->where('student_id', $student->id);
            })
            // Exclude courses where the student already downloaded a certificate
            ->whereDoesntHave('certificateViews', function ($query) use ($student) {
                $query->where('student_id', $student->id)
                    ->where('downloaded', true);
            })
            ->latest()
            ->get()
            ->map(function ($course) {
                $studentsCount = $course->enrollments_count ?? 0;
                
                // Get count of students who have downloaded certificates
                $certificateStudentsCount = CertificateView::where('course_id', $course->id)
                    ->where('downloaded', true)
                    ->count();
                
                // Calculate students count excluding certificate holders
                $studentsCountWithoutCertificates = max(0, $studentsCount - $certificateStudentsCount);
                
                $maxStudents = $course->max_students ?? 30;
                $isFull = $studentsCountWithoutCertificates >= $maxStudents;

                return [
                    'id' => $course->id,
                    'title' => $course->title,
                    'description' => $course->description,
                    'category' => $course->category,
                    'image' => $course->image ? asset('storage/'.$course->image) : null,
                    'teacher' => $course->teacher ? [
                        'id' => $course->teacher->id,
                        'name' => $course->teacher->name,
                        'email' => $course->teacher->email,
                        'avatar' => $course->teacher->avatar,
                    ] : null,
                    'lessons_count' => $course->lessons_count,
                    'students_count' => $studentsCountWithoutCertificates,
                    'max_students' => $maxStudents,
                    'is_full' => $isFull,
                    'created_at' => $course->created_at?->format('M d, Y'),
                ];
            });

        return Inertia::render('Student/Enroll', [
            'availableCourses' => $availableCourses,
        ]);
    }
}

