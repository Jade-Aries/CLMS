<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import {
    BookOpen,
    Trophy,
    TrendingUp,
    Play,
    Calendar,
    CheckSquare,
    HelpCircle,
    List,
    Plus,
    Globe,
    Zap,
    Leaf,
    CheckCircle2,
    Bell,
    ChevronDown,
    X,
    ClipboardList,
} from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { SidebarTrigger } from '@/components/ui/sidebar';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import UserMenuContent from '@/components/UserMenuContent.vue';
import { useInitials } from '@/composables/useInitials';
import { usePage } from '@inertiajs/vue3';

interface Course {
    id: number;
    title: string;
    description?: string;
    category?: string;
    image: string | null;
    teacher?: {
        id: number;
        name: string;
        email: string;
    };
    lessons_count?: number;
    completed_lessons?: number;
    quizzes_count?: number;
    completed_quizzes?: number;
    progress?: number;
    has_started?: boolean;
    can_drop?: boolean;
    enrollment_status?: string | null;
    created_at?: string;
    enrolled_at?: string;
}

interface PendingEnrollment {
    id: number;
    course_id: number;
    course_title: string;
    course_image: string | null;
    requested_at?: string;
}

interface Certificate {
    id: number;
    course_id: number;
    course_title: string;
    course_image: string | null;
    course_category?: string;
    viewed_at?: string;
    downloaded_at?: string | null;
    downloaded: boolean;
}

interface Stats {
    active_courses: number;
    finished_courses: number;
    certificates: number;
    avg_progress: number;
}

interface Props {
    availableCourses: Course[];
    enrolledCourses: Course[];
    pendingEnrollments: PendingEnrollment[];
    certificates: Certificate[];
    stats: Stats;
}

const props = defineProps<Props>();

const page = usePage();
const user = computed(() => page.props.auth?.user);
const userName = computed(() => user.value?.name || 'Student');
const { getInitials: getInitialsFn } = useInitials();
const userInitials = computed(() => user.value ? getInitialsFn(user.value.name) : 'S');

// Helper function to get initials for teacher names
function getInitials(name: string | undefined | null): string {
    return name ? getInitialsFn(name) : '';
}

const showNotifications = ref(false);
const enrollmentForm = useForm({
    course_id: null as number | null,
});

const totalPendingEnrollments = computed(() => props.pendingEnrollments.length);

function goToPendingCourses(): void {
    showNotifications.value = false;
    router.visit('/student/pending-courses');
}

function enrollInCourse(courseId: number): void {
    enrollmentForm.course_id = courseId;
    enrollmentForm.post('/student/enrollments', {
        onSuccess: () => {
            enrollmentForm.reset();
            router.reload();
        },
    });
}

const dropCourseForm = useForm({});

function dropCourse(courseId: number): void {
    if (confirm('Are you sure you want to drop this course? This action cannot be undone.')) {
        dropCourseForm.delete(`/student/enrollments/${courseId}`, {
            onSuccess: () => {
                router.reload();
            },
        });
    }
}


// Get course icon based on category or title
function getCourseIcon(course: Course) {
    const title = course.title.toLowerCase();
    if (title.includes('climate') || title.includes('science')) {
        return Globe;
    }
    if (title.includes('energy') || title.includes('renewable') || title.includes('solar')) {
        return Zap;
    }
    return Leaf;
}
</script>

<template>
    <AppLayout>
        <Head title="Student Dashboard" />

        <!-- Navbar -->
        <nav class="absolute top-0 left-0 right-0 z-50 border-b border-green-200 bg-white/80 backdrop-blur-sm">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-6">
                <div class="flex items-center gap-3">
                    <SidebarTrigger class="shrink-0 text-slate-700 hover:text-emerald-700 hover:bg-emerald-50" />
                    <BookOpen class="h-5 w-5 text-green-700" />
                    <h2 class="text-lg font-semibold text-green-800">Student Dashboard</h2>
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

        <div class="min-h-[calc(100vh-4rem)] pb-12 bg-gradient-to-br from-green-50 to-green-100 pt-16">
            <div class="mx-auto flex max-w-7xl flex-col gap-8 px-6 -mt-4">
                <!-- Welcome Card -->
                <section class="flex flex-col gap-6 rounded-3xl border border-green-200 bg-white p-6 shadow-sm hover:border-green-500 hover:-translate-y-1 hover:shadow-lg transition-all duration-300 lg:flex-row lg:items-center lg:justify-between">
                    <div class="space-y-2">
                        <h1 class="text-3xl font-bold text-green-800">Welcome, {{ userName }}!</h1>
                        <p class="text-gray-600">Continue your climate education journey and track your learning progress.</p>
                    </div>
                    <div class="relative flex items-center justify-end">
                        <button
                            v-if="totalPendingEnrollments > 0"
                            type="button"
                            class="inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-4 py-2 text-xs font-semibold text-emerald-800 shadow-sm hover:border-emerald-300 hover:bg-emerald-100"
                            @click="showNotifications = !showNotifications"
                        >
                            <Bell class="h-4 w-4 text-emerald-700" />
                            <span>Pending Courses</span>
                            <span
                                class="flex h-5 w-5 items-center justify-center rounded-full bg-rose-600 text-[0.65rem] font-bold text-white"
                            >
                                {{ totalPendingEnrollments }}
                            </span>
                            <ChevronDown class="h-3 w-3 text-emerald-700" />
                        </button>

                        <div
                            v-if="showNotifications && totalPendingEnrollments > 0"
                            class="absolute right-0 top-full z-30 mt-3 w-80 rounded-2xl border border-emerald-100 bg-white p-4 text-xs shadow-[0_18px_40px_rgba(16,185,129,0.25)]"
                        >
                            <div class="max-h-[280px] overflow-y-auto">
                                <div class="mb-2">
                                    <p class="text-[0.7rem] font-semibold uppercase tracking-[0.25em] text-slate-400">
                                        Pending Courses
                                    </p>
                                </div>
                                <div v-if="pendingEnrollments.length > 0" class="space-y-2">
                                    <div
                                        v-for="enrollment in pendingEnrollments"
                                        :key="enrollment.id"
                                        class="rounded-lg border border-gray-100 bg-gray-50 p-3 hover:bg-gray-100 cursor-pointer transition-colors"
                                        @click="goToPendingCourses"
                                    >
                                        <p class="font-semibold text-slate-900 line-clamp-1">{{ enrollment.course_title }}</p>
                                        <p v-if="enrollment.requested_at" class="text-[0.65rem] text-slate-500 mt-1">
                                            Requested {{ enrollment.requested_at }}
                                        </p>
                                    </div>
                                </div>
                                <div class="mt-3 pt-3 border-t border-gray-200">
                                    <Button
                                        size="sm"
                                        class="w-full bg-emerald-600 text-white hover:bg-emerald-700 text-xs"
                                        @click="goToPendingCourses"
                                    >
                                        View All Pending Courses
                                    </Button>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

            <!-- Summary Cards -->
            <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-4 mb-8">
                <!-- Active Courses -->
                <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm hover:border-green-500 hover:-translate-y-1 hover:shadow-lg transition-all duration-300">
                    <div class="flex items-center justify-between mb-4">
                        <div class="p-3 rounded-lg bg-green-100">
                            <BookOpen class="h-6 w-6 text-green-600" />
                        </div>
                    </div>
                    <div class="text-3xl font-bold text-slate-900 mb-1">{{ stats.active_courses }}</div>
                    <div class="text-sm text-slate-600">Active Courses</div>
                </div>

                <!-- Finished Courses -->
                <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm hover:border-green-500 hover:-translate-y-1 hover:shadow-lg transition-all duration-300">
                    <div class="flex items-center justify-between mb-4">
                        <div class="p-3 rounded-lg bg-emerald-100">
                            <CheckCircle2 class="h-6 w-6 text-emerald-600" />
                        </div>
                    </div>
                    <div class="text-3xl font-bold text-slate-900 mb-1">{{ stats.finished_courses }}</div>
                    <div class="text-sm text-slate-600">Finished Courses</div>
                </div>

                <!-- Certificates -->
                <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm hover:border-green-500 hover:-translate-y-1 hover:shadow-lg transition-all duration-300">
                    <div class="flex items-center justify-between mb-4">
                        <div class="p-3 rounded-lg bg-yellow-100">
                            <Trophy class="h-6 w-6 text-yellow-600" />
                        </div>
                    </div>
                    <div class="text-3xl font-bold text-slate-900 mb-1">{{ stats.certificates }}</div>
                    <div class="text-sm text-slate-600">Certificates</div>
                </div>

                <!-- Avg. Progress -->
                <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm hover:border-green-500 hover:-translate-y-1 hover:shadow-lg transition-all duration-300">
                    <div class="flex items-center justify-between mb-4">
                        <div class="p-3 rounded-lg bg-blue-100">
                            <TrendingUp class="h-6 w-6 text-blue-600" />
                        </div>
                    </div>
                    <div class="text-3xl font-bold text-green-600 mb-1">{{ stats.avg_progress }}%</div>
                    <div class="text-sm text-slate-600">Avg. Progress</div>
                </div>
            </div>

            <!-- My Courses and Pending Courses Section -->
            <div class="grid gap-6 md:grid-cols-2 mb-8">
                <!-- My Courses Section -->
                <div class="rounded-xl border border-gray-200 bg-white shadow-sm hover:border-green-500 hover:-translate-y-1 hover:shadow-lg transition-all duration-300 overflow-hidden flex flex-col">
                    <div class="p-6 border-b border-gray-100">
                        <h2 class="text-xl font-bold text-green-700 mb-1">My Courses</h2>
                        <p class="text-sm text-slate-600">Manage your courses</p>
                    </div>
                    <div v-if="enrolledCourses.length > 0" class="flex-1 overflow-y-auto p-6 space-y-4" :class="enrolledCourses.length >= 2 ? 'max-h-[600px]' : ''">
                        <div
                            v-for="course in enrolledCourses"
                            :key="course.id"
                            class="rounded-lg border border-gray-200 bg-white overflow-hidden hover:border-green-500 hover:-translate-y-1 hover:shadow-lg transition-all duration-300 cursor-pointer"
                            @click="router.visit(`/student/courses/${course.id}`)"
                        >
                            <div class="relative">
                                <img
                                    v-if="course.image"
                                    :src="course.image"
                                    :alt="course.title"
                                    class="w-full h-32 object-cover"
                                />
                                <div v-else class="w-full h-32 bg-gradient-to-br from-green-100 to-green-200 flex items-center justify-center">
                                    <component :is="getCourseIcon(course)" class="h-12 w-12 text-green-400" />
                                </div>
                                <div class="absolute top-2 left-2">
                                    <span class="text-xs font-semibold text-green-700 bg-green-50 px-2 py-0.5 rounded border border-green-200">
                                        APPROVED
                                    </span>
                                </div>
                            </div>
                            <div class="p-4">
                                <h3 class="text-base font-bold text-slate-900 mb-1 line-clamp-2">{{ course.title }}</h3>
                                <p v-if="course.description" class="text-sm text-slate-600 line-clamp-2 mb-3">
                                    {{ course.description }}
                                </p>
                                <div class="mb-3">
                                    <div class="w-full bg-gray-200 rounded-full h-2 mb-1">
                                        <div
                                            class="bg-green-600 h-2 rounded-full transition-all"
                                            :style="{ width: `${course.progress || 0}%` }"
                                        ></div>
                                    </div>
                                    <p class="text-xs text-slate-600">
                                        Lesson {{ course.completed_lessons || 0 }} of {{ course.lessons_count || 0 }} • {{ course.progress || 0 }}% Complete
                                    </p>
                                </div>
                                <div class="flex items-center gap-2 text-xs mb-3">
                                    <span v-if="course.category" class="text-emerald-600 font-medium">
                                        {{ course.category }}
                                    </span>
                                    <span class="flex items-center gap-1 text-slate-500">
                                        <BookOpen class="h-3.5 w-3.5" />
                                        {{ course.lessons_count || 0 }} lessons
                                    </span>
                                    <span v-if="course.quizzes_count && course.quizzes_count > 0" class="flex items-center gap-1 text-slate-500">
                                        <ClipboardList class="h-3.5 w-3.5" />
                                        {{ course.completed_quizzes || 0 }}/{{ course.quizzes_count }} quizzes
                                    </span>
                                </div>
                                <div class="flex gap-2">
                                    <Button
                                        class="flex-1 bg-green-600 text-white hover:bg-green-700"
                                        @click.stop="router.visit(`/student/courses/${course.id}`)"
                                    >
                                        <Play class="h-4 w-4 mr-2" />
                                        {{ course.has_started ? 'Continue Learning' : 'Start Learning' }}
                                    </Button>
                                    <Button
                                        v-if="course.can_drop"
                                        variant="outline"
                                        size="sm"
                                        class="border-red-300 text-red-700 hover:bg-red-50"
                                        @click.stop="dropCourse(course.id)"
                                        :disabled="dropCourseForm.processing"
                                    >
                                        <X class="h-4 w-4" />
                                    </Button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div v-else class="flex-1 flex items-center justify-center p-6">
                        <div class="text-center">
                            <BookOpen class="h-12 w-12 text-slate-300 mx-auto mb-3" />
                            <p class="text-sm font-medium text-slate-600 mb-1">No enrolled courses</p>
                            <p class="text-xs text-slate-500 mb-4">Start by enrolling in a course</p>
                            <Button
                                size="sm"
                                class="bg-green-600 text-white hover:bg-green-700"
                                @click="router.visit('/student/enroll')"
                            >
                                Browse Courses
                            </Button>
                        </div>
                    </div>
                </div>

                <!-- Pending Courses Section -->
                <div class="rounded-xl border border-gray-200 bg-white shadow-sm hover:border-green-500 hover:-translate-y-1 hover:shadow-lg transition-all duration-300 overflow-hidden flex flex-col">
                    <div class="p-6 border-b border-gray-100">
                        <h2 class="text-xl font-bold text-green-700 mb-1">Pending Courses</h2>
                        <p class="text-sm text-slate-600">Review and manage your pending course submissions.</p>
                    </div>
                    <div v-if="pendingEnrollments.length > 0" class="flex-1 overflow-y-auto p-6 space-y-4">
                        <div
                            v-for="enrollment in pendingEnrollments"
                            :key="enrollment.id"
                            class="rounded-lg border border-gray-200 bg-white overflow-hidden hover:border-green-500 hover:-translate-y-1 hover:shadow-lg transition-all duration-300 cursor-pointer"
                            @click="router.visit(`/student/courses/${enrollment.course_id}`)"
                        >
                            <div class="relative">
                                <img
                                    v-if="enrollment.course_image"
                                    :src="enrollment.course_image"
                                    :alt="enrollment.course_title"
                                    class="w-full h-32 object-cover"
                                />
                                <div v-else class="w-full h-32 bg-gradient-to-br from-yellow-100 to-yellow-200 flex items-center justify-center">
                                    <Calendar class="h-12 w-12 text-yellow-400" />
                                </div>
                                <div class="absolute top-2 left-2">
                                    <span class="text-xs font-semibold text-yellow-700 bg-yellow-50 px-2 py-0.5 rounded border border-yellow-200">
                                        PENDING
                                    </span>
                                </div>
                            </div>
                            <div class="p-4">
                                <h3 class="text-base font-bold text-slate-900 mb-1 line-clamp-2">{{ enrollment.course_title }}</h3>
                                <p class="text-sm text-slate-600 mb-2">
                                    Requested on {{ enrollment.requested_at }}
                                </p>
                                <div class="inline-flex items-center gap-2 px-2 py-1 bg-yellow-50 border border-yellow-200 rounded text-xs">
                                    <Calendar class="h-3 w-3 text-yellow-600" />
                                    <span class="font-medium text-yellow-700">Awaiting Approval</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div v-else class="flex-1 flex items-center justify-center p-6">
                        <div class="w-full border-2 border-dashed border-gray-300 rounded-lg p-8 text-center">
                            <p class="text-sm text-slate-500">No pending courses</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Certificates Section -->
            <div v-if="props.certificates.length > 0" class="mb-8 rounded-xl border border-gray-200 bg-white p-6 shadow-sm hover:border-green-500 hover:-translate-y-1 hover:shadow-lg transition-all duration-300">
                <div class="flex items-center gap-2 mb-6 bg-yellow-600 text-white px-4 py-2 rounded-lg w-fit">
                    <Trophy class="h-5 w-5" />
                    <span class="font-semibold">My Certificates</span>
                </div>
                <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                    <div
                        v-for="certificate in props.certificates"
                        :key="certificate.id"
                        class="rounded-xl border border-gray-200 bg-white p-4 hover:border-green-500 hover:-translate-y-1 hover:shadow-lg transition-all duration-300"
                    >
                        <div class="flex items-start gap-4">
                            <div class="p-3 rounded-lg bg-yellow-100">
                                <Trophy class="h-6 w-6 text-yellow-600" />
                            </div>
                            <div class="flex-1 min-w-0">
                                <h3 class="text-lg font-bold text-slate-900 mb-2">{{ certificate.course_title }}</h3>
                                <p v-if="certificate.course_category" class="text-sm text-emerald-600 mb-2">
                                    {{ certificate.course_category }}
                                </p>
                                <p v-if="certificate.viewed_at" class="text-xs text-slate-500 mb-1">
                                    Earned: {{ certificate.viewed_at }}
                                </p>
                                <p v-if="certificate.downloaded && certificate.downloaded_at" class="text-xs text-slate-500 mb-3">
                                    Downloaded: {{ certificate.downloaded_at }}
                                </p>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    class="w-full border-yellow-600 text-yellow-700 hover:bg-yellow-50"
                                    @click="router.visit(`/student/courses/${certificate.course_id}/certificate`)"
                                >
                                    <Trophy class="h-4 w-4 mr-2" />
                                    View Certificate
                                </Button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            </div>
        </div>
    </AppLayout>
</template>
