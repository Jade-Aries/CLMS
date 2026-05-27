<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Form, Head, router, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import {
    BookOpen,
    Plus,
    Star,
    Users,
    X,
    Bell,
    CheckCircle2,
    XCircle,
    ChevronDown,
} from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { SidebarTrigger } from '@/components/ui/sidebar';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import InputError from '@/components/InputError.vue';
import UserMenuContent from '@/components/UserMenuContent.vue';
import { useInitials } from '@/composables/useInitials';

interface Props {
    stats: {
        totalCourses: number;
        activeStudents: number;
        pendingSubmissions: number;
        avgCourseRating: number;
    };
    courses: Array<{
        id: number;
        title: string;
        description?: string;
        category?: string;
        status: string;
        image: string | null;
        lessons_count: number;
    }>;
    pendingCourses: Array<{
        id: number;
        title: string;
        description?: string;
        category?: string;
        status: string;
        image: string | null;
        created_at?: string;
    }>;
    pendingEnrollments: Array<{
        id: number;
        course_id: number;
        course_title: string;
        course_image: string | null;
        student_name: string;
        student_email: string;
        requested_at: string | null;
        requested_at_full: string | null;
    }>;
}

const props = defineProps<Props>();

const stats = [
    {
        title: 'Total Courses',
        value: props.stats.totalCourses.toLocaleString(),
        icon: BookOpen,
        iconBg: 'bg-blue-100',
        iconColor: 'text-blue-600',
    },
    {
        title: 'Active Students',
        value: props.stats.activeStudents >= 1000 
            ? `${(props.stats.activeStudents / 1000).toFixed(1)}K`
            : props.stats.activeStudents.toLocaleString(),
        icon: Users,
        iconBg: 'bg-purple-100',
        iconColor: 'text-purple-600',
    },
    {
        title: 'Pending Courses',
        value: props.stats.pendingSubmissions.toLocaleString(),
        icon: BookOpen,
        iconBg: 'bg-orange-100',
        iconColor: 'text-orange-600',
    },
    {
        title: 'Teacher Rate',
        value: props.stats.avgCourseRating.toFixed(1),
        icon: Star,
        iconBg: 'bg-yellow-100',
        iconColor: 'text-yellow-600',
    },
];

function getStatusColor(status: string): string {
    return status === 'draft' ? 'text-orange-600' : 'text-green-600';
}

const page = usePage();
const user = computed(() => page.props.auth?.user);
const userName = computed(() => user.value?.name || user.value?.first_name || 'Teacher');
const { getInitials: getInitialsFn } = useInitials();
const userInitials = computed(() => user.value ? getInitialsFn(user.value.name) : 'T');

const showCreateCourse = ref(false);
const showNotifications = ref(false);
const flash = computed(() => page.props.flash as { success?: string } | undefined);
const showSuccessMessage = ref(false);

const hasNotifications = computed(() => props.pendingEnrollments.length > 0);
const totalNotifications = computed(() => props.pendingEnrollments.length);

// Show success message when flash message appears
watch(flash, (newFlash) => {
    if (newFlash?.success) {
        showSuccessMessage.value = true;
    }
}, { immediate: true });

function dismissSuccess() {
    showSuccessMessage.value = false;
}

function viewPendingCourses() {
    showSuccessMessage.value = false;
    router.visit('/teacher/courses/pending');
}

function goToPendingCourses() {
    router.visit('/teacher/courses/pending');
}

function goToEnrollments() {
    showNotifications.value = false;
    router.visit('/teacher/enrollments');
}

function goToEnrollment(enrollmentId: number) {
    showNotifications.value = false;
    router.visit('/teacher/enrollments');
}
</script>

<template>
    <AppLayout>
        <Head title="ECOLEARN - Teacher's Dashboard" />

        <!-- Navbar -->
        <nav class="absolute top-0 left-0 right-0 z-50 border-b border-green-200 bg-white/80 backdrop-blur-sm">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-6">
                <div class="flex items-center gap-3">
                    <SidebarTrigger class="shrink-0 text-slate-700 hover:text-emerald-700 hover:bg-emerald-50" />
                    <h2 class="text-lg font-semibold text-green-800">Teacher Dashboard</h2>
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

        <!-- Floating Success Message -->
        <div
            v-if="flash?.success && showSuccessMessage"
            class="fixed top-20 left-1/2 z-50 -translate-x-1/2 transform"
        >
            <div class="rounded-xl border border-green-300 bg-green-50 px-6 py-4 shadow-lg">
                <div class="flex items-center gap-3">
                    <BookOpen class="h-5 w-5 text-green-600 flex-shrink-0" />
                    <span class="text-sm font-medium text-green-700">{{ flash.success }}</span>
                    <div class="flex items-center gap-2 ml-4">
                        <Button
                            size="sm"
                            variant="outline"
                            class="h-8 border-green-600 text-green-700 hover:bg-green-100 text-xs"
                            @click="viewPendingCourses"
                        >
                            View Course
                        </Button>
                        <Button
                            size="sm"
                            class="h-8 bg-green-600 text-white hover:bg-green-700 text-xs"
                            @click="dismissSuccess"
                        >
                            Okay
                        </Button>
                    </div>
                </div>
            </div>
        </div>

        <div class="min-h-[calc(100vh-4rem)] pb-12 bg-gradient-to-br from-green-50 to-green-100 pt-16">
            <div class="mx-auto flex max-w-7xl flex-col gap-8 px-6 -mt-4">

                <!-- Welcome Card -->
                <section class="flex flex-col gap-6 rounded-3xl border border-green-200 bg-white p-6 shadow-sm hover:border-green-500 hover:-translate-y-1 hover:shadow-lg transition-all duration-300 lg:flex-row lg:items-center lg:justify-between">
                    <div class="space-y-2">
                        <h1 class="text-3xl font-bold text-green-800">Welcome, {{ userName }}!</h1>
                        <p class="text-gray-600">Manage courses, review courses pending, and track performance.</p>
                    </div>
                    <div
                        class="relative flex items-center justify-end"
                    >
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-4 py-2 text-xs font-semibold text-emerald-800 shadow-sm hover:border-emerald-300 hover:bg-emerald-100"
                            @click="showNotifications = !showNotifications"
                        >
                            <Bell class="h-4 w-4 text-emerald-700" />
                            <span>Pending Enrollments</span>
                            <span
                                v-if="totalNotifications > 0"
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
                            <!-- Notifications List -->
                            <div class="max-h-[280px] overflow-y-auto">
                                <div v-if="props.pendingEnrollments.length > 0" class="mb-2">
                                    <p class="text-[0.7rem] font-semibold uppercase tracking-[0.25em] text-slate-400">
                                        Pending Enrollments
                                    </p>
                                </div>
                                <template v-if="props.pendingEnrollments.length > 0">
                                    <template v-for="enrollment in props.pendingEnrollments" :key="enrollment.id">
                                        <article
                                            @click="goToEnrollment(enrollment.id)"
                                            class="mb-2 rounded-xl border border-emerald-100 bg-emerald-50/40 px-3 py-2 text-slate-700 cursor-pointer hover:bg-emerald-100 transition"
                                        >
                                            <p class="font-semibold text-slate-900 line-clamp-1">
                                                {{ enrollment.course_title }}
                                            </p>
                                            <p class="text-[0.7rem] text-slate-500">
                                                {{ enrollment.student_name }} wants to enroll
                                            </p>
                                            <p class="text-[0.7rem] text-emerald-700">
                                                {{ enrollment.requested_at }}
                                            </p>
                                        </article>
                                    </template>
                                </template>
                                <div v-else class="py-4 text-center">
                                    <p class="text-xs text-slate-500">No pending enrollments</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Action Buttons -->
                <div class="flex flex-wrap gap-3">
                    <Button
                        variant="outline"
                        class="border-green-600 text-green-700 hover:bg-green-600 hover:text-white"
                        @click="showCreateCourse = true"
                    >
                        <Plus class="h-4 w-4 mr-2" />
                        Create Course
                    </Button>
                </div>

                <!-- Stats Cards -->
                <section class="grid gap-5 md:grid-cols-2 lg:grid-cols-4">
                    <article
                        v-for="stat in stats"
                        :key="stat.title"
                        class="space-y-3 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm transition-all duration-150 hover:border-emerald-500 hover:-translate-y-1 hover:shadow-lg"
                    >
                        <div class="flex items-center justify-between">
                            <p class="text-sm font-semibold text-gray-500">
                                {{ stat.title }}
                            </p>
                            <div class="flex h-12 w-12 items-center justify-center rounded-2xl" :class="stat.iconBg">
                                <component :is="stat.icon" class="h-6 w-6" :class="stat.iconColor" />
                            </div>
                        </div>
                        <div>
                            <p class="text-3xl font-semibold text-green-700">
                                {{ stat.value }}
                            </p>
                        </div>
                    </article>
                </section>

                <!-- Main Content Grid -->
                <div class="grid gap-6 lg:grid-cols-2">
                    <!-- Your Courses Section -->
                    <section class="rounded-3xl border border-green-200 bg-white p-6 shadow-sm hover:border-green-500 hover:-translate-y-1 hover:shadow-lg transition-all duration-300">
                        <!-- Section Header -->
                        <div class="mb-6 pb-4 border-b border-green-100">
                            <h2 class="text-xl font-bold text-green-800">My Courses</h2>
                            <p class="text-sm text-gray-600 mt-1">Manage your courses</p>
                        </div>
                        <div class="space-y-4 max-h-[500px] overflow-y-auto">
                                <article
                                    v-for="course in props.courses"
                                    :key="course.id"
                                    @click="router.visit('/teacher/courses')"
                                    class="rounded-2xl border border-gray-200 bg-white overflow-hidden shadow-sm hover:border-green-500 hover:-translate-y-1 hover:shadow-lg transition-all duration-300 cursor-pointer"
                                >
                                    <!-- Course Image Header -->
                                    <div class="relative h-40 bg-gradient-to-br from-green-100 to-green-200">
                                        <img
                                            v-if="course.image"
                                            :src="course.image"
                                            :alt="course.title"
                                            class="h-full w-full object-cover"
                                        />
                                        <div
                                            v-else
                                            class="h-full w-full flex items-center justify-center"
                                        >
                                            <BookOpen class="h-12 w-12 text-green-400" />
                                        </div>
                                        <!-- Status Badge -->
                                        <div class="absolute top-3 left-3">
                                            <span
                                                class="inline-block rounded-lg px-3 py-1 text-xs font-semibold uppercase border-2 bg-white/90 backdrop-blur-sm"
                                                :class="course.status === 'approved' ? 'text-green-700 border-green-300' : 'text-orange-700 border-orange-300'"
                                            >
                                                {{ course.status }}
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <!-- Course Content -->
                                    <div class="p-4 space-y-2">
                                        <h3 class="text-base font-bold text-gray-900 line-clamp-2">
                                            {{ course.title }}
                                        </h3>
                                        <p
                                            v-if="course.description"
                                            class="text-xs text-gray-600 line-clamp-2"
                                        >
                                            {{ course.description }}
                                        </p>
                                        <div class="flex items-center gap-3 text-xs text-gray-500 pt-2 border-t border-gray-100">
                                            <span v-if="course.category" class="text-emerald-600 font-medium">
                                                {{ course.category }}
                                            </span>
                                            <span>
                                                {{ course.lessons_count || 0 }} lessons
                                            </span>
                                        </div>
                                    </div>
                                </article>
                                <div
                                    v-if="props.courses.length === 0"
                                    class="rounded-2xl border border-dashed border-gray-300 bg-gray-50 p-8 text-center"
                                >
                                    <p class="text-sm text-gray-500">No courses yet</p>
                                </div>
                        </div>
                    </section>

                    <!-- Pending Courses Section -->
                    <section id="pending-courses" class="rounded-3xl border border-green-200 bg-white p-6 shadow-sm hover:border-green-500 hover:-translate-y-1 hover:shadow-lg transition-all duration-300">
                        <!-- Section Header -->
                        <div class="mb-6 pb-4 border-b border-green-100">
                            <h2 class="text-xl font-bold text-green-800">Pending Courses</h2>
                            <p class="text-sm text-gray-600 mt-1">Review and manage your pending course submissions.</p>
                        </div>
                        <div class="space-y-4 max-h-[500px] overflow-y-auto">
                                <article
                                    v-for="course in props.pendingCourses"
                                    :key="course.id"
                                    @click="goToPendingCourses"
                                    class="rounded-2xl border border-gray-200 bg-white overflow-hidden shadow-sm hover:border-green-500 hover:-translate-y-1 hover:shadow-lg transition-all duration-300 cursor-pointer"
                                >
                                    <!-- Course Image Header -->
                                    <div class="relative h-40 bg-gradient-to-br from-orange-100 to-orange-200">
                                        <img
                                            v-if="course.image"
                                            :src="course.image"
                                            :alt="course.title"
                                            class="h-full w-full object-cover"
                                        />
                                        <div
                                            v-else
                                            class="h-full w-full flex items-center justify-center"
                                        >
                                            <BookOpen class="h-12 w-12 text-orange-400" />
                                        </div>
                                        <!-- Status Badge -->
                                        <div class="absolute top-3 left-3">
                                            <span class="inline-block rounded-lg px-3 py-1 text-xs font-semibold uppercase border-2 bg-white/90 backdrop-blur-sm text-orange-700 border-orange-300">
                                                {{ course.status }}
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <!-- Course Content -->
                                    <div class="p-4 space-y-2">
                                        <h3 class="text-base font-bold text-gray-900 line-clamp-2">
                                            {{ course.title }}
                                        </h3>
                                        <p
                                            v-if="course.description"
                                            class="text-xs text-gray-600 line-clamp-2"
                                        >
                                            {{ course.description }}
                                        </p>
                                        <p
                                            v-if="course.created_at"
                                            class="text-xs text-gray-400"
                                        >
                                            Created {{ course.created_at }}
                                        </p>
                                    </div>
                                </article>
                                <div
                                    v-if="props.pendingCourses.length === 0"
                                    class="rounded-2xl border border-dashed border-gray-300 bg-gray-50 p-8 text-center"
                                >
                                    <p class="text-sm text-gray-500">No pending courses</p>
                                </div>
                        </div>
                    </section>
                </div>
            </div>
        </div>

        <!-- Create Course Modal -->
        <div
            v-if="showCreateCourse"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/30 px-4"
            @click.self="showCreateCourse = false"
        >
            <div
                class="w-full max-w-4xl rounded-3xl border border-green-200/80 bg-white/95 p-8 shadow-[0_24px_60px_rgba(15,118,110,0.45)]"
            >
                <header class="mb-6 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <Plus class="h-6 w-6 text-green-600" />
                        <h2 class="text-2xl font-semibold text-slate-900">
                            Create New Course
                        </h2>
                    </div>
                    <button
                        type="button"
                        @click="showCreateCourse = false"
                        class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </header>

                <Form
                    action="/teacher/courses"
                    method="post"
                    v-slot="{ errors, processing }"
                    :enctype="'multipart/form-data'"
                    @success="showCreateCourse = false"
                    class="space-y-6"
                >
                    <div class="grid gap-6 md:grid-cols-2">
                        <!-- Left Column: Course Details -->
                        <div class="space-y-6">
                            <div class="grid gap-2">
                                <Label for="title" class="text-sm font-semibold text-slate-700">
                                    Course Title <span class="text-red-500">*</span>
                                </Label>
                                <Input
                                    id="title"
                                    name="title"
                                    required
                                    placeholder="Enter course title"
                                    class="border-green-200 focus:border-green-500"
                                />
                                <InputError :message="errors.title" />
                            </div>

                            <div class="grid gap-2">
                                <Label for="description" class="text-sm font-semibold text-slate-700">
                                    Course Description <span class="text-red-500">*</span>
                                </Label>
                                <textarea
                                    id="description"
                                    name="description"
                                    required
                                    rows="6"
                                    placeholder="Describe what students will learn"
                                    class="flex min-h-[120px] w-full rounded-md border border-green-200 bg-white px-3 py-2 text-sm ring-offset-white placeholder:text-slate-400 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-green-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                                ></textarea>
                                <InputError :message="errors.description" />
                            </div>

                            <div class="grid gap-2">
                                <Label for="category" class="text-sm font-semibold text-slate-700">
                                    Category <span class="text-red-500">*</span>
                                </Label>
                                <select
                                    id="category"
                                    name="category"
                                    required
                                    class="flex h-10 w-full rounded-md border border-green-200 bg-white px-3 py-2 text-sm ring-offset-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-green-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    <option value="">Select category</option>
                                    <option value="Climate Science">Climate Science</option>
                                    <option value="Renewable Energy">Renewable Energy</option>
                                    <option value="Sustainability">Sustainability</option>
                                    <option value="Climate Policy">Climate Policy</option>
                                    <option value="Green Technology">Green Technology</option>
                                </select>
                                <InputError :message="errors.category" />
                            </div>

                            <div class="grid gap-2">
                                <Label for="max_students" class="text-sm font-semibold text-slate-700">
                                    Maximum Students <span class="text-red-500">*</span>
                                </Label>
                                <Input
                                    id="max_students"
                                    name="max_students"
                                    type="number"
                                    min="1"
                                    max="1000"
                                    required
                                    :value="30"
                                    placeholder="Enter maximum number of students"
                                    class="border-green-200 focus:border-green-500"
                                />
                                <p class="text-xs text-slate-500">Maximum number of students that can enroll in this course</p>
                                <InputError :message="errors.max_students" />
                            </div>
                        </div>

                        <!-- Right Column: Course Image -->
                        <div class="space-y-6">
                            <div class="grid gap-2">
                                <Label for="image" class="text-sm font-semibold text-slate-700">
                                    Course Image
                                </Label>
                                <div class="space-y-2">
                                    <input
                                        id="image"
                                        name="image"
                                        type="file"
                                        accept="image/*"
                                        class="block w-full text-sm text-slate-500 file:mr-4 file:rounded-md file:border-0 file:bg-green-600 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white hover:file:bg-green-700"
                                    />
                                    <p class="text-xs text-slate-500">
                                        Upload course thumbnail (optional)
                                    </p>
                                </div>
                                <InputError :message="errors.image" />
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
                        <Button
                            type="button"
                            variant="outline"
                            @click="showCreateCourse = false"
                            class="border-slate-300 text-slate-700 hover:bg-slate-50"
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            :disabled="processing"
                            class="bg-green-600 text-white hover:bg-green-700"
                        >
                            <Plus class="h-4 w-4 mr-2" />
                            Create Course
                        </Button>
                    </div>
                </Form>
            </div>
        </div>
    </AppLayout>
</template>

