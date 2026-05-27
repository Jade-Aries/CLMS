<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { BookOpen, LayoutGrid, GraduationCap, Filter, Eye, X } from 'lucide-vue-next';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { SidebarTrigger } from '@/components/ui/sidebar';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import UserMenuContent from '@/components/UserMenuContent.vue';
import { useInitials } from '@/composables/useInitials';
import { computed, ref } from 'vue';

interface LessonSummary {
    id: number;
    title: string;
    created_at: string | null;
}

interface CourseCard {
    id: number;
    title: string;
    description: string;
    category: string;
    image: string | null;
    status: string;
    teacher: {
        name: string;
        email: string;
        avatar?: string | null;
    } | null;
    lessons_count?: number;
    students_count?: number;
    lessons?: LessonSummary[];
    created_at: string | null;
    created_at_full: string | null;
}

const props = defineProps<{
    courses: CourseCard[];
    approvedCount: number;
    pendingCount: number;
    categories: string[];
}>();

type StatusFilter = 'all' | 'approved' | 'pending';
type CategoryFilter = 'all' | string;

const statusFilter = ref<StatusFilter>('all');
const categoryFilter = ref<CategoryFilter>('all');

const filteredCourses = computed(() => {
    let filtered = props.courses;

    if (statusFilter.value !== 'all') {
        filtered = filtered.filter((course) => course.status === statusFilter.value);
    }

    if (categoryFilter.value !== 'all') {
        filtered = filtered.filter((course) => course.category === categoryFilter.value);
    }

    return filtered;
});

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

const selectedCourse = ref<CourseCard | null>(null);

function viewCourseDetails(course: CourseCard) {
    selectedCourse.value = course;
}

function closeCourseDetails() {
    selectedCourse.value = null;
}

const page = usePage();
const authUser = computed(() => page.props.auth?.user);
const userName = computed(
    () => authUser.value?.name || authUser.value?.first_name || 'Admin',
);
const { getInitials } = useInitials();
const userInitials = computed(() =>
    authUser.value ? getInitials(authUser.value.name) : 'A',
);
</script>

<template>
    <AppLayout>
        <Head title="Course Management" />

        <!-- Navbar -->
        <nav
            class="absolute top-0 left-0 right-0 z-50 border-b border-green-200 bg-white/80 backdrop-blur-sm"
        >
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-6">
                <div class="flex items-center gap-3">
                    <SidebarTrigger class="shrink-0 text-slate-700 hover:text-emerald-700 hover:bg-emerald-50" />
                    <BookOpen class="h-5 w-5 text-green-700" />
                    <h2 class="text-lg font-semibold text-green-800">
                        Courses
                    </h2>
                </div>
                <div class="flex items-center gap-4">
                    <span class="text-sm font-medium text-gray-700">
                        {{ userName }}
                    </span>
                    <DropdownMenu>
                        <DropdownMenuTrigger as-child>
                            <Button
                                variant="ghost"
                                class="relative h-10 w-10 rounded-full"
                            >
                                <Avatar class="h-10 w-10">
                                    <AvatarImage
                                        v-if="authUser?.avatar"
                                        :src="authUser.avatar"
                                        :alt="userName"
                                    />
                                    <AvatarFallback
                                        class="bg-green-100 text-green-700"
                                    >
                                        {{ userInitials }}
                                    </AvatarFallback>
                                </Avatar>
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent class="w-56" align="end">
                            <UserMenuContent v-if="authUser" :user="authUser" />
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
            </div>
        </nav>

        <div
            class="min-h-[calc(100vh-4rem)] bg-gradient-to-b from-emerald-50 via-white to-emerald-50 py-10"
        >
            <div class="mx-auto max-w-6xl px-6 space-y-8 pt-4">
                <!-- Header -->
                <header
                    class="flex flex-col gap-4 rounded-3xl border border-emerald-100/80 bg-white/95 px-6 py-6 shadow-sm md:flex-row md:items-center md:justify-between"
                >
                    <div>
                        <p
                            class="text-xs font-semibold uppercase tracking-[0.35em] text-emerald-700"
                        >
                            Course Management
                        </p>
                        <h1 class="text-2xl font-semibold text-slate-900">
                            All Courses
                        </h1>
                    </div>
                </header>

                <!-- Summary Cards -->
                <section class="grid gap-4 md:grid-cols-2">
                    <article
                        class="flex items-center justify-between rounded-2xl border border-emerald-100 bg-white/95 p-4 shadow-sm transition-all duration-150 hover:border-emerald-500 hover:-translate-y-1 hover:shadow-lg"
                    >
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">
                                Total Approved Courses
                            </p>
                            <p class="mt-1 text-2xl font-semibold text-slate-900">
                                {{ props.approvedCount }}
                            </p>
                        </div>
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600"
                        >
                            <BookOpen class="h-5 w-5" />
                        </div>
                    </article>
                    <article
                        class="flex items-center justify-between rounded-2xl border border-orange-100 bg-white/95 p-4 shadow-sm transition-all duration-150 hover:border-orange-500 hover:-translate-y-1 hover:shadow-lg"
                    >
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">
                                Pending Courses
                            </p>
                            <p class="mt-1 text-2xl font-semibold text-slate-900">
                                {{ props.pendingCount }}
                            </p>
                        </div>
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-xl bg-orange-50 text-orange-600"
                        >
                            <BookOpen class="h-5 w-5" />
                        </div>
                    </article>
                </section>

                <!-- Courses Section -->
                <section class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="flex items-center gap-2 text-lg font-semibold text-slate-900">
                            <BookOpen class="h-5 w-5 text-emerald-600" />
                            All Courses
                        </h2>
                        
                        <!-- Filters -->
                        <div class="flex items-center gap-3">
                            <div class="flex items-center gap-2">
                                <Filter class="h-4 w-4 text-slate-500" />
                                <select
                                    v-model="statusFilter"
                                    class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                >
                                    <option value="all">All Status</option>
                                    <option value="approved">Approved</option>
                                    <option value="pending">Pending</option>
                                </select>
                            </div>
                            <select
                                v-model="categoryFilter"
                                class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                            >
                                <option value="all">All Categories</option>
                                <option
                                    v-for="category in props.categories"
                                    :key="category"
                                    :value="category"
                                >
                                    {{ category }}
                                </option>
                            </select>
                        </div>
                    </div>

                    <div
                        v-if="filteredCourses.length"
                        class="grid gap-6 md:grid-cols-2 xl:grid-cols-3"
                    >
                        <article
                            v-for="course in filteredCourses"
                            :key="course.id"
                            class="flex flex-col rounded-2xl border border-slate-200 bg-white/95 overflow-hidden shadow-sm transition-all duration-150 hover:border-emerald-500 hover:-translate-y-1 hover:shadow-lg"
                        >
                            <!-- Course Image Header -->
                            <div class="relative h-48" :class="course.status === 'pending' ? 'bg-gradient-to-br from-orange-100 to-orange-200' : 'bg-gradient-to-br from-emerald-100 to-emerald-200'">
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
                                    <BookOpen :class="course.status === 'pending' ? 'h-16 w-16 text-orange-400' : 'h-16 w-16 text-emerald-400'" />
                                </div>
                                <!-- Status Badge -->
                                <div class="absolute top-3 left-3">
                                    <span
                                        class="inline-block rounded-lg px-3 py-1 text-xs font-semibold uppercase border-2 bg-white/90 backdrop-blur-sm"
                                        :class="course.status === 'pending' ? 'text-orange-700 border-orange-300' : 'text-emerald-700 border-emerald-300'"
                                    >
                                        {{ course.status }}
                                    </span>
                                </div>
                            </div>

                            <!-- Course Content -->
                            <div class="flex flex-1 flex-col p-5 space-y-3">
                                <h3 class="text-lg font-bold text-slate-900 line-clamp-2">
                                    {{ course.title }}
                                </h3>
                                <p
                                    class="text-sm text-slate-600 line-clamp-3 flex-1"
                                >
                                    {{ course.description }}
                                </p>

                                <div class="space-y-2 pt-2 border-t border-slate-100">
                                    <div class="flex items-center gap-2 text-xs text-slate-500">
                                        <span class="font-medium text-emerald-600">
                                            {{ course.category }}
                                        </span>
                                    </div>
                                    <div
                                        v-if="course.teacher"
                                        class="flex items-center gap-2 text-xs text-slate-500"
                                    >
                                        <GraduationCap class="h-3.5 w-3.5 text-slate-400" />
                                        <div class="flex items-center gap-2">
                                            <Avatar class="h-5 w-5">
                                                <AvatarImage v-if="course.teacher?.avatar" :src="course.teacher.avatar" :alt="course.teacher.name" />
                                                <AvatarFallback class="text-xs bg-emerald-100 text-emerald-700">
                                                    {{ getInitials(course.teacher.name) }}
                                                </AvatarFallback>
                                            </Avatar>
                                            <span>{{ course.teacher.name }}</span>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-4 text-xs text-slate-500">
                                        <span class="flex items-center gap-1">
                                            <LayoutGrid class="h-3.5 w-3.5 text-slate-400" />
                                            {{ course.lessons_count ?? 0 }} lessons
                                        </span>
                                        <span class="flex items-center gap-1">
                                            <GraduationCap class="h-3.5 w-3.5 text-slate-400" />
                                            {{ course.students_count ?? 0 }} students
                                        </span>
                                    </div>
                                    <div
                                        v-if="course.created_at"
                                        class="text-xs text-slate-400"
                                    >
                                        Created {{ course.created_at }}
                                    </div>
                                </div>

                                <!-- Action Buttons -->
                                <div class="flex items-center gap-2 pt-2 border-t border-slate-100">
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        class="border-blue-300 text-blue-700 text-xs font-semibold hover:bg-blue-50"
                                        @click="viewCourseDetails(course)"
                                    >
                                        <Eye class="h-3 w-3 mr-1" />
                                        View
                                    </Button>
                                    <template v-if="course.status === 'pending'">
                                        <Button
                                            size="sm"
                                            class="bg-emerald-600 text-xs font-semibold hover:bg-emerald-700"
                                            @click="approveCourse(course.id)"
                                        >
                                            Approve
                                        </Button>
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            class="border-red-300 text-red-700 text-xs font-semibold hover:bg-red-50"
                                            @click="rejectCourse(course.id)"
                                        >
                                            Reject
                                        </Button>
                                    </template>
                                </div>
                            </div>
                        </article>
                    </div>

                    <div
                        v-else
                        class="flex items-center justify-center rounded-2xl border border-dashed border-slate-200 bg-white/70 p-10 text-sm text-slate-500"
                    >
                        No courses found with the selected filters.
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
                                    Status
                                </label>
                                <p class="text-sm font-medium mt-1" :class="selectedCourse.status === 'pending' ? 'text-orange-700' : 'text-emerald-700'">
                                    {{ selectedCourse.status.toUpperCase() }}
                                </p>
                            </div>
                        </div>

                        <div>
                            <label class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-400">
                                Created
                            </label>
                            <p class="text-sm text-slate-600 mt-1">
                                {{ selectedCourse.created_at }}
                            </p>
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

                        <div
                            v-if="selectedCourse.lessons && selectedCourse.lessons.length"
                            class="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-4"
                        >
                            <div class="flex items-center justify-between mb-2">
                                <label class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-400">
                                    Lessons Created
                                </label>
                                <span class="text-xs font-semibold text-slate-500">
                                    {{ selectedCourse.lessons_count ?? selectedCourse.lessons.length }} total
                                </span>
                            </div>
                            <ul class="space-y-2 max-h-40 overflow-y-auto">
                                <li
                                    v-for="lesson in selectedCourse.lessons"
                                    :key="lesson.id"
                                    class="flex items-center justify-between text-sm text-slate-800"
                                >
                                    <span class="line-clamp-1">
                                        {{ lesson.title }}
                                    </span>
                                    <span class="ml-3 text-xs text-slate-400">
                                        {{ lesson.created_at || '' }}
                                    </span>
                                </li>
                            </ul>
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
                        <template v-if="selectedCourse.status === 'pending'">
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
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

