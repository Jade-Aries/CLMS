<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EnrollmentApprovalController extends Controller
{
    public function index(): Response
    {
        $teacher = auth()->user();

        $pendingEnrollments = Enrollment::where('teacher_id', $teacher->id)
            ->where('status', 'pending')
            ->with(['course:id,title,image', 'student:id,name,email'])
            ->latest()
            ->get()
            ->map(function ($enrollment) {
                // Count approved enrollments for this course
                $course = $enrollment->course;
                $approvedCount = Enrollment::where('course_id', $enrollment->course_id)
                    ->where('status', 'approved')
                    ->count();
                
                $maxStudents = $course->max_students ?? 30;
                $isFull = $approvedCount >= $maxStudents;

                return [
                    'id' => $enrollment->id,
                    'course' => [
                        'id' => $enrollment->course->id,
                        'title' => $enrollment->course->title,
                        'image' => $enrollment->course->image ? asset('storage/'.$enrollment->course->image) : null,
                    ],
                    'student' => [
                        'id' => $enrollment->student->id,
                        'name' => $enrollment->student->name,
                        'email' => $enrollment->student->email,
                    ],
                    'students_count' => $approvedCount,
                    'max_students' => $maxStudents,
                    'is_full' => $isFull,
                    'requested_at' => $enrollment->created_at?->format('M d, Y'),
                ];
            });

        return Inertia::render('Teacher/Enrollments', [
            'pendingEnrollments' => $pendingEnrollments,
        ]);
    }

    public function approve(Request $request, Enrollment $enrollment): RedirectResponse
    {
        if ($enrollment->teacher_id !== $request->user()->id) {
            abort(403);
        }

        // Check if course has reached the max student limit
        $course = $enrollment->course;
        $maxStudents = $course->max_students ?? 30;
        $approvedEnrollmentsCount = Enrollment::where('course_id', $enrollment->course_id)
            ->where('status', 'approved')
            ->count();

        if ($approvedEnrollmentsCount >= $maxStudents) {
            return redirect()
                ->back()
                ->withErrors(['enrollment' => "This course has reached its maximum capacity of {$maxStudents} students. Cannot approve more enrollments."]);
        }

        $enrollment->update([
            'status' => 'approved',
            'approved_at' => now(),
        ]);

        return redirect()
            ->back()
            ->with('success', 'Enrollment approved successfully.');
    }

    public function reject(Request $request, Enrollment $enrollment): RedirectResponse
    {
        if ($enrollment->teacher_id !== $request->user()->id) {
            abort(403);
        }

        $request->validate([
            'rejection_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $enrollment->update([
            'status' => 'rejected',
            'rejected_at' => now(),
            'rejection_reason' => $request->input('rejection_reason'),
        ]);

        return redirect()
            ->back()
            ->with('success', 'Enrollment rejected.');
    }
}
