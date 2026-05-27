<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Course;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $stats = $this->getStats();
        $pendingStudents = $this->getPendingStudents();
        $pendingCourses = $this->getPendingCourses();
        $recentActivity = $this->getRecentActivity();
        $allActivities = $this->combineActivities($recentActivity);

        return Inertia::render('Admin/Dashboard', [
            'stats' => $stats,
            'recentActivity' => $allActivities,
            'pendingStudents' => $pendingStudents,
            'pendingStudentsCount' => $pendingStudents->count(),
            'pendingCourses' => $pendingCourses,
        ]);
    }

    /**
     * @return array<string, int>
     */
    private function getStats(): array
    {
        return [
            'totalUsers' => User::count(),
            'students' => User::where('role', 'student')->where('status', 'approved')->count(),
            'teachers' => User::where('role', 'teacher')->where('status', 'approved')->count(),
            'admins' => User::where('role', 'admin')->count(),
            'activeCourses' => Course::where('status', 'approved')->count(),
            'pendingUsersCount' => User::where('status', 'pending')->count(),
            'pendingCoursesCount' => Course::where('status', 'pending')->count(),
        ];
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function getPendingStudents(): Collection
    {
        return User::where('role', 'student')
            ->where('status', 'pending')
            ->orderByDesc('created_at')
            ->get(['id', 'name', 'email', 'created_at'])
            ->map(function (User $user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name ?? $user->email,
                    'email' => $user->email,
                    'joinedAtHuman' => $user->created_at ? $user->created_at->diffForHumans() : '',
                ];
            })
            ->values();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function getPendingCourses(): Collection
    {
        return Course::where('status', 'pending')
            ->with('teacher:id,name,email,avatar')
            ->orderByDesc('created_at')
            ->get()
            ->map(function (Course $course) {
                return [
                    'id' => $course->id,
                    'title' => $course->title,
                    'description' => $course->description,
                    'category' => $course->category,
                    'image' => $course->image ? asset('storage/' . $course->image) : null,
                    'teacher' => $course->teacher ? [
                        'name' => $course->teacher->name,
                        'email' => $course->teacher->email,
                    ] : null,
                    'createdAt' => $course->created_at ? $course->created_at->diffForHumans() : '',
                ];
            })
            ->values();
    }

    /**
     * @return array{recentActivity: Collection, recentlyApprovedUsers: Collection, recentlyApprovedCourses: Collection}
     */
    private function getRecentActivity(): array
    {
        $recentActivity = User::query()
            ->select(['name', 'email', 'role', 'created_at'])
            ->orderByDesc('created_at')
            ->limit(5)
            ->get()
            ->map(function (User $user) {
                return [
                    'name' => $user->name ?? $user->email,
                    'email' => $user->email,
                    'role' => ucfirst($user->role ?? 'user'),
                    'joinedAtHuman' => $user->created_at ? $user->created_at->diffForHumans() : '',
                    'joinedAt' => $user->created_at ? $user->created_at->toDateTimeString() : null,
                ];
            })
            ->values();

        $recentlyApprovedUsers = User::where('status', 'approved')
            ->where('role', 'student')
            ->where('updated_at', '>=', now()->subDays(7))
            ->whereColumn('updated_at', '>', 'created_at')
            ->orderByDesc('updated_at')
            ->limit(10)
            ->get(['id', 'name', 'email', 'role', 'updated_at'])
            ->map(function (User $user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name ?? $user->email,
                    'email' => $user->email,
                    'role' => ucfirst($user->role ?? 'user'),
                    'approvedAt' => $user->updated_at ? $user->updated_at->diffForHumans() : '',
                    'approvedAtDate' => $user->updated_at ? $user->updated_at->toDateTimeString() : null,
                    'type' => 'user_approved',
                ];
            })
            ->values();

        $recentlyApprovedCourses = Course::where('status', 'approved')
            ->where('updated_at', '>=', now()->subDays(7))
            ->whereColumn('updated_at', '>', 'created_at')
            ->with('teacher:id,name,email,avatar')
            ->orderByDesc('updated_at')
            ->limit(10)
            ->get()
            ->map(function (Course $course) {
                return [
                    'id' => $course->id,
                    'title' => $course->title,
                    'teacher' => $course->teacher ? [
                        'name' => $course->teacher->name,
                        'email' => $course->teacher->email,
                        'avatar' => $course->teacher->avatar,
                    ] : null,
                    'approvedAt' => $course->updated_at ? $course->updated_at->diffForHumans() : '',
                    'approvedAtDate' => $course->updated_at ? $course->updated_at->toDateTimeString() : null,
                    'type' => 'course_approved',
                ];
            })
            ->values();

        return [
            'recentActivity' => $recentActivity,
            'recentlyApprovedUsers' => $recentlyApprovedUsers,
            'recentlyApprovedCourses' => $recentlyApprovedCourses,
        ];
    }

    /**
     * @param array{recentActivity: Collection, recentlyApprovedUsers: Collection, recentlyApprovedCourses: Collection} $activities
     * @return Collection<int, array<string, mixed>>
     */
    private function combineActivities(array $activities): Collection
    {
        return collect()
            ->merge($activities['recentActivity']->map(fn($activity) => array_merge($activity, ['type' => 'user_registered', 'date' => $activity['joinedAt']])))
            ->merge($activities['recentlyApprovedUsers']->map(fn($activity) => array_merge($activity, ['date' => $activity['approvedAtDate']])))
            ->merge($activities['recentlyApprovedCourses']->map(fn($activity) => array_merge($activity, ['date' => $activity['approvedAtDate']])))
            ->sortByDesc('date')
            ->take(10)
            ->values();
    }
}

