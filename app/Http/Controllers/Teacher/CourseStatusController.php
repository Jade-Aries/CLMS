<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Course;
use Illuminate\Http\RedirectResponse;

class CourseStatusController extends Controller
{
    public function markAsFinished(Course $course): RedirectResponse
    {
        if ($course->teacher_id !== auth()->id()) {
            abort(403);
        }

        if ($course->status !== 'approved') {
            return redirect()
                ->back()
                ->with('error', 'Only approved courses can be marked as finished.');
        }

        $course->update([
            'status' => 'finished',
            'finished_at' => now(),
            'enrollment_open' => false, // default to closed once finished
        ]);

        return redirect()
            ->back()
            ->with('success', 'Course marked as finished. Students who meet the requirements can now print certificates.');
    }

    public function openEnrollment(Course $course): RedirectResponse
    {
        if ($course->teacher_id !== auth()->id()) {
            abort(403);
        }

        if ($course->status !== 'finished') {
            return redirect()
                ->back()
                ->with('error', 'Only finished courses can toggle enrollment.');
        }

        $course->update(['enrollment_open' => true]);

        return redirect()
            ->back()
            ->with('success', 'Enrollment opened for this finished course.');
    }

    public function closeEnrollment(Course $course): RedirectResponse
    {
        if ($course->teacher_id !== auth()->id()) {
            abort(403);
        }

        if ($course->status !== 'finished') {
            return redirect()
                ->back()
                ->with('error', 'Only finished courses can toggle enrollment.');
        }

        $course->update(['enrollment_open' => false]);

        return redirect()
            ->back()
            ->with('success', 'Enrollment closed for this finished course.');
    }
}
