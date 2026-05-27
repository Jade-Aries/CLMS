<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Laravel\Fortify\Features;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canRegister' => Features::enabled(Features::registration()),
    ]);
})->name('home');

Route::get('/courses', \App\Http\Controllers\PublicCourseController::class)
    ->name('courses.public');

Route::get('/admin/login', function (Request $request) {
    // Always use the main login page for all roles
    if ($request->user()) {
        $user = $request->user();
        if ($user->role === 'admin') {
            return redirect()->route('dashboard');
        }
        if ($user->role === 'teacher') {
            return redirect()->route('teacher.dashboard');
        }
        if ($user->role === 'student') {
            return redirect()->route('student.dashboard');
        }

        return redirect()->route('home');
    }

    return redirect()->route('login');
})->name('admin.login');

Route::get('dashboard', DashboardController::class)
    ->middleware(['auth', 'verified', 'admin'])
    ->name('dashboard');

Route::middleware(['auth', 'verified', 'teacher'])->prefix('teacher')->name('teacher.')->group(function () {
    Route::get('dashboard', \App\Http\Controllers\Teacher\TeacherDashboardController::class)
        ->name('dashboard');
    Route::get('courses', [\App\Http\Controllers\Teacher\CourseController::class, 'index'])
        ->name('courses.index');
    Route::get('courses/pending', [\App\Http\Controllers\Teacher\CourseController::class, 'pending'])
        ->name('courses.pending');
    Route::get('courses/finished', [\App\Http\Controllers\Teacher\CourseController::class, 'finished'])
        ->name('courses.finished');
    Route::post('courses', [\App\Http\Controllers\Teacher\CourseController::class, 'store'])
        ->name('courses.store');
    Route::put('courses/{course}', [\App\Http\Controllers\Teacher\CourseController::class, 'update'])
        ->name('courses.update');
    Route::delete('courses/{course}', [\App\Http\Controllers\Teacher\CourseController::class, 'destroy'])
        ->name('courses.destroy');
    Route::delete('courses/{course}/enrollments/{enrollment}', [\App\Http\Controllers\Teacher\CourseController::class, 'unenroll'])
        ->name('courses.enrollments.unenroll');
    Route::post('courses/{course}/lessons', [\App\Http\Controllers\Teacher\LessonController::class, 'store'])
        ->name('courses.lessons.store');
    Route::post('quizzes', [\App\Http\Controllers\Teacher\QuizController::class, 'store'])
        ->name('quizzes.store');
    Route::get('quizzes/{quiz}', [\App\Http\Controllers\Teacher\QuizController::class, 'show'])
        ->name('quizzes.show');
    Route::put('quizzes/{quiz}', [\App\Http\Controllers\Teacher\QuizController::class, 'update'])
        ->name('quizzes.update');
    Route::get('enrollments', [\App\Http\Controllers\Teacher\EnrollmentApprovalController::class, 'index'])
        ->name('enrollments.index');
    Route::post('enrollments/{enrollment}/approve', [\App\Http\Controllers\Teacher\EnrollmentApprovalController::class, 'approve'])
        ->name('enrollments.approve');
    Route::post('enrollments/{enrollment}/reject', [\App\Http\Controllers\Teacher\EnrollmentApprovalController::class, 'reject'])
        ->name('enrollments.reject');
    Route::get('ratings', [\App\Http\Controllers\Teacher\RatingController::class, 'index'])
        ->name('ratings.index');
    Route::post('courses/{course}/mark-finished', [\App\Http\Controllers\Teacher\CourseStatusController::class, 'markAsFinished'])
        ->name('courses.mark-finished');
    Route::post('courses/{course}/open-enrollment', [\App\Http\Controllers\Teacher\CourseStatusController::class, 'openEnrollment'])
        ->name('courses.open-enrollment');
    Route::post('courses/{course}/close-enrollment', [\App\Http\Controllers\Teacher\CourseStatusController::class, 'closeEnrollment'])
        ->name('courses.close-enrollment');
});

use App\Http\Controllers\Admin\CourseApprovalController;
use App\Http\Controllers\Admin\CourseController;
use App\Http\Controllers\Admin\StudentApprovalController;
use App\Http\Controllers\Admin\TeacherApprovalController;
use App\Http\Controllers\Admin\TeacherController;
use App\Http\Controllers\Admin\UserController;

Route::middleware(['auth', 'verified', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::post('teachers/{user}/approve', [TeacherApprovalController::class, 'approve'])
        ->name('teachers.approve');
    Route::post('teachers/{user}/reject', [TeacherApprovalController::class, 'reject'])
        ->name('teachers.reject');
    Route::delete('users/{user}', [UserController::class, 'destroy'])
        ->name('users.destroy');

    Route::post('students/{user}/approve', [StudentApprovalController::class, 'approve'])
        ->name('students.approve');

    Route::post('courses/{course}/approve', [CourseApprovalController::class, 'approve'])
        ->name('courses.approve');
    Route::post('courses/{course}/reject', [CourseApprovalController::class, 'reject'])
        ->name('courses.reject');

    Route::get('users', [UserController::class, 'index'])
        ->name('users.index');

    Route::get('courses', [CourseController::class, 'index'])
        ->name('courses.index');

    Route::get('teachers', [TeacherController::class, 'index'])
        ->name('teachers.index');
    Route::get('teachers/create', [TeacherController::class, 'create'])
        ->name('teachers.create');
    Route::post('teachers', [TeacherController::class, 'store'])
        ->name('teachers.store');
    Route::get('teachers/{user}', [TeacherController::class, 'show'])
        ->name('teachers.show');
});

Route::middleware(['auth', 'verified', 'student'])->prefix('student')->name('student.')->group(function () {
    Route::get('dashboard', \App\Http\Controllers\Student\StudentDashboardController::class)
        ->name('dashboard');
    Route::get('enroll', [\App\Http\Controllers\Student\EnrollController::class, 'index'])
        ->name('enroll.index');
    Route::get('pending-courses', [\App\Http\Controllers\Student\PendingCoursesController::class, 'index'])
        ->name('pending-courses.index');
    Route::get('my-courses', [\App\Http\Controllers\Student\MyCoursesController::class, 'index'])
        ->name('my-courses.index');
    Route::get('finished-courses', [\App\Http\Controllers\Student\FinishedCoursesController::class, 'index'])
        ->name('finished-courses.index');
    Route::post('enrollments', [\App\Http\Controllers\Student\EnrollmentController::class, 'store'])
        ->name('enrollments.store');
    Route::delete('enrollments/{course}', [\App\Http\Controllers\Student\EnrollmentController::class, 'drop'])
        ->name('enrollments.drop');
    Route::get('courses/{course}', [\App\Http\Controllers\Student\CourseController::class, 'show'])
        ->name('courses.show');
    Route::get('quizzes/{quiz}', [\App\Http\Controllers\Student\QuizController::class, 'show'])
        ->name('quizzes.show');
    Route::post('quizzes/{quiz}/submit', [\App\Http\Controllers\Student\QuizController::class, 'submit'])
        ->name('quizzes.submit');
    Route::post('quizzes/{quiz}/finalize', [\App\Http\Controllers\Student\QuizController::class, 'finalize'])
        ->name('quizzes.finalize');
    Route::get('rate-teacher', [\App\Http\Controllers\Student\RateTeacherController::class, 'index'])
        ->name('rate-teacher.index');
    Route::post('rate-teacher', [\App\Http\Controllers\Student\RateTeacherController::class, 'store'])
        ->name('rate-teacher.store');
    Route::get('courses/{course}/certificate', [\App\Http\Controllers\Student\CertificateController::class, 'show'])
        ->name('courses.certificate');
    Route::get('courses/{course}/certificate/download', [\App\Http\Controllers\Student\CertificateController::class, 'downloadPdf'])
        ->name('courses.certificate.download');
    Route::post('courses/{course}/certificate/done', [\App\Http\Controllers\Student\CertificateController::class, 'markAsDone'])
        ->name('courses.certificate.done');
});

require __DIR__.'/settings.php';
