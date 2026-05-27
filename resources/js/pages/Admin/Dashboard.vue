<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, usePage } from '@inertiajs/vue3';
import { Award, Bell, BookOpen, ChevronDown, GraduationCap, SmilePlus, Users, LayoutGrid, Eye, X, Clock, FileQuestion, CheckCircle, BookCheck } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { SidebarTrigger } from '@/components/ui/sidebar';
import UserMenuContent from '@/components/UserMenuContent.vue';
import { useInitials } from '@/composables/useInitials';

interface Props {
    stats: {
        totalUsers: number;
        students: number;
        teachers: number;
        admins: number;
        activeCourses: number;
        pendingUsersCount: number;
        pendingCoursesCount: number;
    };
    recentActivity: Array<{
        type: 'user_registered' | 'user_approved' | 'course_approved';
        name?: string;
        email?: string;
        role?: string;
        joinedAtHuman?: string;
        joinedAt?: string | null;
        title?: string;
        teacher?: {
            name: string;
            email: string;
            avatar?: string | null;
        } | null;
        approvedAt?: string;
        approvedAtDate?: string | null;
        date?: string | null;
    }>;
    pendingStudents: Array<{
        id: number;
        name: string;
        email: string;
        joinedAtHuman: string;
    }>;
    pendingStudentsCount: number;
    pendingCourses: Array<{
        id: number;
        title: string;
        description: string;
        category: string;
        image: string | null;
        teacher: {
            name: string;
            email: string;
            avatar?: string | null;
        } | null;
        createdAt: string;
    }>;
}

function approveStudent(userId: number) {
    router.post(`/admin/students/${userId}/approve`, {}, {
        preserveScroll: true,
    });
}

function approveCourse(courseId: number) {
    router.post(`/admin/courses/${courseId}/approve`, {}, {
        preserveScroll: true,
    });
}

function rejectCourse(courseId: number) {
    router.post(`/admin/courses/${courseId}/reject`, {}, {
        preserveScroll: true,
    });
}

const selectedCourse = ref<Props['pendingCourses'][0] | null>(null);

function viewCourseDetails(course: Props['pendingCourses'][0]) {
    selectedCourse.value = course;
}

function closeCourseDetails() {
    selectedCourse.value = null;
}

const props = defineProps<Props>();

const showNotifications = ref(false);
const { getInitials } = useInitials();

const stats = computed(() => [
    {
        title: 'Total Users',
        value: props.stats.totalUsers.toLocaleString(),
        icon: Users,
        iconBg: 'bg-slate-900/90',
        iconColor: 'text-white',
    },
    {
        title: 'Active Courses',
        value: props.stats.activeCourses.toLocaleString(),
        icon: BookOpen,
        iconBg: 'bg-emerald-50',
        iconColor: 'text-emerald-600',
    },
    {
        title: 'Teachers',
        value: props.stats.teachers.toLocaleString(),
        icon: GraduationCap,
        iconBg: 'bg-amber-50',
        iconColor: 'text-amber-600',
    },
    {
        title: 'Students',
        value: props.stats.students.toLocaleString(),
        icon: Award,
        iconBg: 'bg-sky-50',
        iconColor: 'text-sky-600',
    },
    {
        title: 'Pending Users',
        value: props.stats.pendingUsersCount.toLocaleString(),
        icon: Clock,
        iconBg: 'bg-orange-50',
        iconColor: 'text-orange-600',
    },
    {
        title: 'Pending Courses',
        value: props.stats.pendingCoursesCount.toLocaleString(),
        icon: FileQuestion,
        iconBg: 'bg-rose-50',
        iconColor: 'text-rose-600',
    },
]);

const activities = computed(() =>
    props.recentActivity.map((activity) => {
        if (activity.type === 'user_registered') {
            return {
                title: 'New user registered',
                description: `${activity.name} joined the platform`,
                meta: activity.joinedAtHuman || 'Recently',
                icon: SmilePlus,
                accent: 'text-emerald-600',
            };
        } else if (activity.type === 'user_approved') {
            return {
                title: 'User approved',
                description: `${activity.name} (${activity.role}) was approved`,
                meta: activity.approvedAt || 'Recently',
                icon: CheckCircle,
                accent: 'text-emerald-600',
            };
        } else if (activity.type === 'course_approved') {
            return {
                title: 'Course approved',
                description: `${activity.title} by ${activity.teacher?.name || 'Unknown'}`,
                meta: activity.approvedAt || 'Recently',
                icon: BookCheck,
                accent: 'text-emerald-600',
            };
        }
        return {
            title: 'Activity',
            description: 'Unknown activity',
            meta: 'Recently',
            icon: SmilePlus,
            accent: 'text-emerald-600',
        };
    }),
);

const hasPendingStudents = computed(
    () => props.pendingStudentsCount > 0,
);

const hasPendingCourses = computed(
    () => props.pendingCourses.length > 0,
);

const totalNotifications = computed(
    () => props.pendingStudentsCount + props.pendingCourses.length,
);

const hasNotifications = computed(
    () => totalNotifications.value > 0,
);

const scrollToPendingStudents = (): void => {
    showNotifications.value = false;
    const el = document.getElementById('pending-students');
    if (el) {
        setTimeout(() => {
            el.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }, 100);
    }
};

const scrollToPendingCourses = (): void => {
    showNotifications.value = false;
    const el = document.getElementById('pending-courses');
    if (el) {
        setTimeout(() => {
            el.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }, 100);
    }
};

const goToStudent = (studentId: number): void => {
    showNotifications.value = false;
    scrollToPendingStudents();
};

const goToCourse = (courseId: number): void => {
    showNotifications.value = false;
    scrollToPendingCourses();
};

// Combine all notifications and limit to 5 visible, rest scrollable
const recentNotifications = computed(() => {
    const notifications: Array<{
        type: 'student' | 'course';
        id: number;
        title: string;
        subtitle: string;
        time: string;
        color: 'emerald' | 'orange';
        data: any;
    }> = [];

    // Add all students
    props.pendingStudents.forEach((student) => {
        notifications.push({
            type: 'student',
            id: student.id,
            title: student.name,
            subtitle: student.email,
            time: student.joinedAtHuman,
            color: 'emerald',
            data: student,
        });
    });

    // Add all courses
    props.pendingCourses.forEach((course) => {
        notifications.push({
            type: 'course',
            id: course.id,
            title: course.title,
            subtitle: `${course.teacher?.name || 'Unknown'} • ${course.category}`,
            time: course.createdAt,
            color: 'orange',
            data: course,
        });
    });

    return notifications;
});

const visibleNotifications = computed(() => recentNotifications.value.slice(0, 5));
const hasMoreNotifications = computed(() => recentNotifications.value.length > 5);

const page = usePage();
const user = computed(() => page.props.auth?.user);
const userName = computed(() => user.value?.name || user.value?.first_name || 'Admin');
const { getInitials: getInitialsFn } = useInitials();
const userInitials = computed(() => user.value ? getInitialsFn(user.value.name) : 'A');
</script>

<template>
    <AppLayout>
        <Head title="ECOLEARN - Admin Dashboard" />

        <!-- Navbar -->
        <nav class="absolute top-0 left-0 right-0 z-50 border-b border-green-200 bg-white/80 backdrop-blur-sm">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-6">
                <div class="flex items-center gap-3">
                    <SidebarTrigger class="shrink-0 text-slate-700 hover:text-emerald-700 hover:bg-emerald-50" />
                    <LayoutGrid class="h-5 w-5 text-green-700" />
                    <h2 class="text-lg font-semibold text-green-800">Admin Dashboard</h2>
                </div>
                <div class="flex items-center gap-4">
                    <span class="text-sm font-medium text-gray-700">{{ userName }}</span>
                    <DropdownMenu>
                        <DropdownMenuTrigger as-child>
                            <Button variant="ghost" class="relative h-10 w-10 rounded-full">
                                <Avatar class="h-10 w-10">
                                    <AvatarImage v-if="user?.avatar" :src="user.avatar" :alt="userName" />
                                    <AvatarFallback class="bg-green-100 text-green-700">
                                        {{ userInitials }}
                                    </AvatarFallback>
                                </Avatar>
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent class="w-56" align="end">
                            <UserMenuContent v-if="user" :user="user" />
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
            </div>
        </nav>

        <div
            class="min-h-[calc(100vh-4rem)] pb-12 pt-16"
            style="background: linear-gradient(to bottom, hsl(150 40% 96%), white, hsl(150 40% 96%));"
        >
            <div class="mx-auto flex max-w-6xl flex-col gap-8 px-6 -mt-4">
                <header class="flex flex-col gap-6 rounded-3xl border border-slate-200 bg-white shadow-sm hover:border-green-500 hover:-translate-y-1 hover:shadow-lg transition-all duration-300 px-6 py-8 lg:flex-row lg:items-center lg:justify-between">
                    <div class="space-y-1">
                        <p class="text-xs font-semibold uppercase tracking-[0.35em] text-emerald-700">
                            Admin Panel
                        </p>
                        <h1 class="text-3xl font-semibold text-slate-900 leading-snug">
                            Dashboard Overview
                        </h1>
                        <p class="text-sm text-slate-500">Welcome back, Admin</p>
                    </div>
                    <div
                        v-if="hasNotifications"
                        class="relative flex items-center justify-end"
                    >
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-4 py-2 text-xs font-semibold text-emerald-800 shadow-sm hover:border-emerald-300 hover:bg-emerald-100"
                            @click="showNotifications = !showNotifications"
                        >
                            <Bell class="h-4 w-4 text-emerald-700" />
                            <span>Notifications</span>
                            <span
                                class="flex h-5 w-5 items-center justify-center rounded-full bg-rose-600 text-[0.65rem] font-bold text-white"
                            >
                                {{ totalNotifications }}
                            </span>
                            <ChevronDown class="h-3 w-3 text-emerald-700" />
                        </button>

                        <div
                            v-if="showNotifications"
                            class="absolute right-0 top-full z-30 mt-3 w-80 rounded-2xl border border-emerald-100 bg-white p-4 text-xs shadow-[0_18px_40px_rgba(16,185,129,0.25)]"
                        >
                            <!-- Combined Notifications List (5 items visible, scrollable for more) -->
                            <div class="max-h-[280px] overflow-y-auto">
                                <template v-for="(notification, index) in recentNotifications" :key="`${notification.type}-${notification.id}`">
                                    <!-- Show section headers only when first item of that type appears -->
                                    <div
                                        v-if="notification.type === 'student' && index === 0 || (notification.type === 'student' && recentNotifications[index - 1]?.type !== 'student')"
                                        class="mb-2"
                                    >
                                        <p class="text-[0.7rem] font-semibold uppercase tracking-[0.25em] text-slate-400">
                                            Pending students
                                        </p>
                                    </div>
                                    <div
                                        v-if="notification.type === 'course' && (index === 0 || recentNotifications[index - 1]?.type !== 'course')"
                                        class="mt-4 mb-2"
                                    >
                                        <p class="text-[0.7rem] font-semibold uppercase tracking-[0.25em] text-slate-400">
                                            Pending courses
                                        </p>
                                    </div>

                                    <!-- Notification Item -->
                                    <article
                                        v-if="notification.type === 'student'"
                                        @click="goToStudent(notification.id)"
                                        class="mb-2 rounded-xl border border-emerald-100 bg-emerald-50/40 px-3 py-2 text-slate-700 cursor-pointer hover:bg-emerald-100 transition"
                                    >
                                        <p class="font-semibold text-slate-900">
                                            {{ notification.title }}
                                        </p>
                                        <p class="text-[0.7rem] text-slate-500">
                                            {{ notification.subtitle }}
                                        </p>
                                        <p class="text-[0.7rem] text-emerald-700">
                                            {{ notification.time }}
                                        </p>
                                    </article>

                                    <article
                                        v-if="notification.type === 'course'"
                                        @click="goToCourse(notification.id)"
                                        class="mb-2 rounded-xl border border-orange-100 bg-orange-50/40 px-3 py-2 text-slate-700 cursor-pointer hover:bg-orange-100 transition"
                                    >
                                        <p class="font-semibold text-slate-900 line-clamp-1">
                                            {{ notification.title }}
                                        </p>
                                        <p class="text-[0.7rem] text-slate-500">
                                            {{ notification.subtitle }}
                                        </p>
                                        <p class="text-[0.7rem] text-orange-700">
                                            {{ notification.time }}
                                        </p>
                                    </article>
                                </template>
                            </div>
                        </div>
                    </div>
                </header>

                <section class="grid gap-5 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
                    <article
                        v-for="(stat) in stats"
                        :key="stat.title"
                        class="space-y-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition-all duration-150 hover:border-emerald-500 hover:-translate-y-1 hover:shadow-lg"
                    >
                        <div class="flex items-center justify-between">
                            <p class="text-sm font-semibold text-slate-500">
                                {{ stat.title }}
                            </p>
                        </div>
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-3xl font-semibold text-slate-900">
                                    {{ stat.value }}
                                </p>
                            </div>
                            <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-900" :class="stat.iconBg">
                                <component :is="stat.icon" class="h-6 w-6" :class="stat.iconColor" />
                            </div>
                        </div>
                    </article>
                </section>

                <!-- Pending students -->
                <section
                    v-if="hasPendingStudents"
                    id="pending-students"
                    class="rounded-3xl border border-emerald-200 bg-white p-6 shadow-sm hover:border-green-500 hover:-translate-y-1 hover:shadow-lg transition-all duration-300"
                >
                    <div class="flex items-center justify-between mb-4">
                        <p
                            class="text-sm font-semibold uppercase tracking-[0.4em] text-emerald-700"
                        >
                            Pending Students
                        </p>
                        <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                            {{ props.pendingStudentsCount }} awaiting approval
                        </span>
                    </div>

                    <div class="space-y-3">
                        <article
                            v-for="student in props.pendingStudents"
                            :key="student.id"
                            class="flex items-center justify-between rounded-2xl border border-emerald-100 bg-emerald-50/40 px-4 py-3 transition-all duration-300 hover:border-green-500 hover:bg-white hover:-translate-y-1 hover:shadow-lg"
                        >
                            <div>
                                <p class="text-sm font-semibold text-slate-900">
                                    {{ student.name }}
                                </p>
                                <p class="text-xs text-slate-500">
                                    {{ student.email }} • {{ student.joinedAtHuman }}
                                </p>
                            </div>
                            <Button
                                size="sm"
                                class="bg-emerald-600 px-4 text-xs font-semibold hover:bg-emerald-700"
                                @click="approveStudent(student.id)"
                            >
                                Approve
                            </Button>
                        </article>
                    </div>
                </section>

                <!-- Pending Courses -->
                <section
                    id="pending-courses"
                    v-if="props.pendingCourses.length > 0"
                    class="rounded-3xl border border-emerald-200 bg-white p-6 shadow-sm hover:border-green-500 hover:-translate-y-1 hover:shadow-lg transition-all duration-300"
                >
                    <div class="flex items-center justify-between mb-4">
                        <p
                            class="text-sm font-semibold uppercase tracking-[0.4em] text-emerald-700"
                        >
                            Pending Courses
                        </p>
                        <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                            {{ props.pendingCourses.length }} awaiting approval
                        </span>
                    </div>

                    <div class="space-y-3">
                        <article
                            v-for="course in props.pendingCourses"
                            :key="course.id"
                            class="flex items-center justify-between rounded-2xl border border-emerald-100 bg-emerald-50/40 px-4 py-3 transition-all duration-300 hover:border-green-500 hover:bg-white hover:-translate-y-1 hover:shadow-lg"
                        >
                            <div class="flex items-center gap-4 flex-1">
                                <div
                                    v-if="course.image"
                                    class="h-16 w-16 rounded-lg overflow-hidden bg-emerald-100 flex-shrink-0"
                                >
                                    <img
                                        :src="course.image"
                                        :alt="course.title"
                                        class="h-full w-full object-cover"
                                    />
                                </div>
                                <div
                                    v-else
                                    class="h-16 w-16 rounded-lg bg-emerald-100 flex items-center justify-center flex-shrink-0"
                                >
                                    <BookOpen class="h-8 w-8 text-emerald-600" />
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-semibold text-slate-900">
                                        {{ course.title }}
                                    </p>
                                    <p class="text-xs text-slate-500 line-clamp-1">
                                        {{ course.description }}
                                    </p>
                                    <p class="text-xs text-slate-400 mt-1">
                                        {{ course.category }} • {{ course.teacher?.name || 'Unknown' }} • {{ course.createdAt }}
                                    </p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 ml-4">
                                <Button
                                    size="sm"
                                    variant="outline"
                                    class="border-blue-300 text-blue-700 px-3 text-xs font-semibold hover:bg-blue-50"
                                    @click="viewCourseDetails(course)"
                                >
                                    <Eye class="h-3 w-3 mr-1" />
                                    View Details
                                </Button>
                                <Button
                                    size="sm"
                                    class="bg-emerald-600 px-4 text-xs font-semibold hover:bg-emerald-700"
                                    @click="approveCourse(course.id)"
                                >
                                    Approve
                                </Button>
                                <Button
                                    size="sm"
                                    variant="outline"
                                    class="border-red-300 text-red-700 px-4 text-xs font-semibold hover:bg-red-50"
                                    @click="rejectCourse(course.id)"
                                >
                                    Reject
                                </Button>
                            </div>
                        </article>
                    </div>
                </section>

                <!-- Recent activity -->
                <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm hover:border-green-500 hover:-translate-y-1 hover:shadow-lg transition-all duration-300">
                    <div class="space-y-3">
                        <p class="text-sm font-semibold uppercase tracking-[0.4em] text-emerald-700">
                            Recent Activity
                        </p>
                        <div class="space-y-4">
                            <article
                                v-for="(activity, index) in activities"
                                :key="index"
                                class="flex items-start gap-4 rounded-2xl border border-emerald-50 bg-emerald-50/40 p-4 transition-all duration-300 hover:border-green-500 hover:bg-white hover:-translate-y-1 hover:shadow-lg"
                            >
                                <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white shadow-sm">
                                    <component :is="activity.icon" class="h-5 w-5 text-emerald-600" />
                                </div>
                                <div class="flex-1 space-y-1">
                                    <h3 class="text-base font-semibold text-emerald-800">
                                        {{ activity.title }}
                                    </h3>
                                    <p class="text-sm text-emerald-700">{{ activity.description }}</p>
                                </div>
                                <span class="text-xs font-semibold uppercase tracking-wide text-emerald-600">
                                    {{ activity.meta }}
                                </span>
                            </article>
                            <div
                                v-if="activities.length === 0"
                                class="rounded-2xl border border-emerald-50 bg-emerald-50/40 p-8 text-center"
                            >
                                <p class="text-sm text-emerald-700">No recent activity</p>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>

        <!-- Course Details Modal -->
        <div
            v-if="selectedCourse"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/30 px-4"
            @click.self="closeCourseDetails"
        >
            <div
                class="w-full max-w-3xl rounded-3xl border border-emerald-200/80 bg-white/95 p-8 shadow-[0_24px_60px_rgba(15,118,110,0.45)] max-h-[90vh] overflow-y-auto"
            >
                <header class="mb-6 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <BookOpen class="h-6 w-6 text-emerald-600" />
                        <h2 class="text-2xl font-semibold text-slate-900">
                            Course Details
                        </h2>
                    </div>
                    <button
                        type="button"
                        @click="closeCourseDetails"
                        class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </header>

                <div class="space-y-6">
                    <!-- Course Image -->
                    <div class="relative h-64 bg-gradient-to-br from-emerald-100 to-emerald-200 rounded-xl overflow-hidden">
                        <img
                            v-if="selectedCourse.image"
                            :src="selectedCourse.image"
                            :alt="selectedCourse.title"
                            class="h-full w-full object-cover"
                        />
                        <div
                            v-else
                            class="h-full w-full flex items-center justify-center"
                        >
                            <BookOpen class="h-20 w-20 text-emerald-400" />
                        </div>
                    </div>

                    <!-- Course Information -->
                    <div class="space-y-4">
                        <div>
                            <label class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-400">
                                Course Title
                            </label>
                            <h3 class="text-xl font-bold text-slate-900 mt-1">
                                {{ selectedCourse.title }}
                            </h3>
                        </div>

                        <div>
                            <label class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-400">
                                Description
                            </label>
                            <p class="text-sm text-slate-700 mt-1 whitespace-pre-wrap">
                                {{ selectedCourse.description }}
                            </p>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-400">
                                    Category
                                </label>
                                <p class="text-sm font-medium text-emerald-700 mt-1">
                                    {{ selectedCourse.category }}
                                </p>
                            </div>
                            <div>
                                <label class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-400">
                                    Created
                                </label>
                                <p class="text-sm text-slate-600 mt-1">
                                    {{ selectedCourse.createdAt }}
                                </p>
                            </div>
                        </div>

                        <div v-if="selectedCourse.teacher">
                            <label class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-400">
                                Created By
                            </label>
                            <div class="mt-1 flex items-center gap-3">
                                <Avatar class="h-10 w-10">
                                    <AvatarImage v-if="selectedCourse.teacher?.avatar" :src="selectedCourse.teacher.avatar" :alt="selectedCourse.teacher.name" />
                                    <AvatarFallback class="bg-emerald-100 text-emerald-700">
                                        {{ getInitials(selectedCourse.teacher.name) }}
                                    </AvatarFallback>
                                </Avatar>
                                <div>
                                <p class="text-sm font-medium text-slate-900">
                                    {{ selectedCourse.teacher.name }}
                                </p>
                                <p class="text-xs text-slate-500">
                                    {{ selectedCourse.teacher.email }}
                                </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
                        <Button
                            type="button"
                            variant="outline"
                            @click="closeCourseDetails"
                            class="border-slate-300 text-slate-700 hover:bg-slate-50"
                        >
                            Close
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            class="border-red-300 text-red-700 hover:bg-red-50"
                            @click="rejectCourse(selectedCourse.id); closeCourseDetails();"
                        >
                            Reject
                        </Button>
                        <Button
                            type="button"
                            class="bg-emerald-600 text-white hover:bg-emerald-700"
                            @click="approveCourse(selectedCourse.id); closeCourseDetails();"
                        >
                            Approve
                        </Button>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

