<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use Illuminate\Http\RedirectResponse;

class CourseApprovalController extends Controller
{
    public function approve(Course $course): RedirectResponse
    {
        $course->update([
            'status' => 'approved',
        ]);

        return redirect()
            ->back()
            ->with('status', 'Course approved successfully.');
    }

    public function reject(Course $course): RedirectResponse
    {
        $course->update([
            'status' => 'rejected',
        ]);

        return redirect()
            ->back()
            ->with('status', 'Course rejected.');
    }
}
