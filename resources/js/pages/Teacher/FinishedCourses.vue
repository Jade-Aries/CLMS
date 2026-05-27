<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import {
    BookOpen,
    CheckCircle2,
    Calendar,
    Users,
    Filter,
    Eye,
    X,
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

interface Student {
    id: number;
    name: string;
    email: string;
    avatar?: string | null;
    average_percentage?: number | null;
}

interface Props {
    finishedCourses: Array<{
        id: number;
        title: string;
        description?: string;
        category?: string;
        status: string;
        enrollment_open?: boolean;
        image: string | null;
        lessons_count?: number;
        students_count?: number;
        max_students?: number;
        created_at?: string;
        finished_at?: string;
        completed_students?: Student[];
        certificate_students?: Student[];
        enrolled_students?: Student[];
        average_percentage?: number | null;
    }>;
}

const props = defineProps<Props>();

const page = usePage();
const user = computed(() => page.props.auth?.user);
const userName = computed(() => user.value?.name || user.value?.first_name || 'Teacher');
const { getInitials: getInitialsFn } = useInitials();
const userInitials = computed(() => user.value ? getInitialsFn(user.value.name) : 'T');

const selectedCategory = ref<string | null>(null);
const selectedCourse = ref<Props['finishedCourses'][0] | null>(null);
const showCourseDetails = ref(false);
const showEnrolledList = ref(false);

const categories = [
    'All Categories',
    'Climate Science',
    'Renewable Energy',
    'Sustainability',
    'Climate Policy',
    'Green Technology',
];

const filteredCourses = computed(() => {
    if (!selectedCategory.value || selectedCategory.value === 'All Categories') {
        return props.finishedCourses;
    }
    return props.finishedCourses.filter((course) => course.category === selectedCategory.value);
});

const totalFinishedCourses = computed(() => props.finishedCourses.length);

function toggleEnrollment(courseId: number, open: boolean): void {
    const actionText = open ? 'open this course enrollment?' : 'close this course enrollment?';
    if (!confirm(`Are you sure you want to ${actionText}`)) {
        return;
    }
    const url = open ? `/teacher/courses/${courseId}/open-enrollment` : `/teacher/courses/${courseId}/close-enrollment`;
    router.post(url, {}, {
        preserveScroll: true,
        onSuccess: () => router.reload({ only: ['finishedCourses'] }),
    });
}

function viewCourse(course: Props['finishedCourses'][0]): void {
    selectedCourse.value = course;
    showCourseDetails.value = true;
    showEnrolledList.value = false;
}

function closeCourseDetails(): void {
    showCourseDetails.value = false;
    selectedCourse.value = null;
    showEnrolledList.value = false;
}

const completedStudentsWithoutCertificates = computed(() => {
    if (!selectedCourse.value) {
        return [];
    }
    const completed = selectedCourse.value.completed_students || [];
    const withCertificates = selectedCourse.value.certificate_students || [];
    const certificateStudentIds = new Set(withCertificates.map(s => s.id));
    return completed.filter(student => !certificateStudentIds.has(student.id));
});

const incompleteStudents = computed(() => {
    if (!selectedCourse.value) {
        return [];
    }

    const enrolled = selectedCourse.value.enrolled_students || [];
    const completedIds = new Set(
        (selectedCourse.value.completed_students || []).map((s) => s.id),
    );
    const certificateIds = new Set(
        (selectedCourse.value.certificate_students || []).map((s) => s.id),
    );

    return enrolled.filter(
        (student) => !completedIds.has(student.id) && !certificateIds.has(student.id),
    );
});

const studentsCountWithoutCertificates = computed(() => {
    if (!selectedCourse.value) {
        return 0;
    }
    const totalStudents = selectedCourse.value.students_count || 0;
    const certificateStudents = selectedCourse.value.certificate_students?.length || 0;
    return Math.max(0, totalStudents - certificateStudents);
});
</script>

<template>
    <AppLayout>
        <Head title="ECOLEARN - Finished Courses" />

        <!-- Navbar -->
        <nav class="absolute top-0 left-0 right-0 z-50 border-b border-green-200 bg-white/80 backdrop-blur-sm">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-6">
                <div class="flex items-center gap-3">
                    <SidebarTrigger class="shrink-0 text-slate-700 hover:text-emerald-700 hover:bg-emerald-50" />
                    <CheckCircle2 class="h-5 w-5 text-green-700" />
                    <h2 class="text-lg font-semibold text-green-800">Finished Courses</h2>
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
                <!-- Header Card -->
                <section class="rounded-3xl border border-green-200 bg-white p-6 shadow-sm">
                    <div class="space-y-2">
                        <h1 class="text-3xl font-bold text-green-800">Finished Courses</h1>
                        <p class="text-gray-600">View all your completed courses.</p>
                    </div>
                </section>

                <!-- Stats Section -->
                <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    <!-- Total Finished Courses Card -->
                    <section class="rounded-2xl border border-green-200 bg-white p-6 shadow-sm transition-all duration-200 hover:border-green-500 hover:-translate-y-1 hover:shadow-md">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Total Finished Courses</p>
                                <p class="text-3xl font-bold text-green-800 mt-2">{{ totalFinishedCourses }}</p>
                            </div>
                            <div class="flex h-12 w-12 items-center justify-center rounded-full bg-green-100">
                                <CheckCircle2 class="h-6 w-6 text-green-600" />
                            </div>
                        </div>
                    </section>
                </div>

                <!-- Category Filter Section -->
                <section class="space-y-4">
                    <h2 class="flex items-center gap-2 text-lg font-semibold text-slate-900">
                        <Filter class="h-5 w-5 text-green-600" />
                        Filter by Category
                    </h2>

                    <!-- Filter pills -->
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <button
                            v-for="category in categories"
                            :key="category"
                            type="button"
                            @click="selectedCategory = category === 'All Categories' ? null : category"
                            class="rounded-full border px-3 py-1 font-semibold transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md"
                            :class="
                                (selectedCategory === null && category === 'All Categories') ||
                                selectedCategory === category
                                    ? 'border-green-500 bg-green-600 text-white shadow-sm'
                                    : 'border-slate-200 bg-white text-slate-700 hover:border-green-400 hover:text-green-700'
                            "
                        >
                            {{ category }}
                        </button>
                    </div>
                </section>

                <!-- Finished Courses Grid -->
                <section v-if="filteredCourses.length > 0" class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    <article
                        v-for="course in filteredCourses"
                        :key="course.id"
                        class="rounded-2xl border border-gray-200 bg-white overflow-hidden shadow-sm hover:border-green-500 hover:shadow-lg transition-all duration-200 hover:-translate-y-1"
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
                                <span class="inline-block rounded-lg px-3 py-1 text-xs font-semibold uppercase border-2 bg-white/90 backdrop-blur-sm text-green-700 border-green-300">
                                    {{ course.status }}
                                </span>
                            </div>
                        </div>
                        
                        <!-- Course Content -->
                        <div class="p-5 space-y-3">
                            <h3 class="text-lg font-bold text-gray-900 line-clamp-2">
                                {{ course.title }}
                            </h3>
                            <p
                                v-if="course.description"
                                class="text-sm text-gray-600 line-clamp-2"
                            >
                                {{ course.description }}
                            </p>
                            <div v-if="course.category" class="text-xs">
                                <span class="text-emerald-600 font-medium">
                                    {{ course.category }}
                                </span>
                            </div>
                            
                            <!-- Course Stats -->
                            <div class="flex items-center gap-4 text-xs text-gray-500 pt-2 border-t border-gray-100">
                                <span class="flex items-center gap-1">
                                    <BookOpen class="h-3.5 w-3.5" />
                                    {{ course.lessons_count || 0 }} lessons
                                </span>
                                <span class="flex items-center gap-1">
                                    <Users class="h-3.5 w-3.5" />
                                    {{ (course.students_count || 0) - (course.certificate_students?.length || 0) }}/{{ course.max_students || 30 }} students
                                </span>
                            </div>

                            <!-- Dates -->
                            <div class="space-y-1 text-xs text-gray-400 pt-2 border-t border-gray-100">
                                <p v-if="course.created_at" class="flex items-center gap-1">
                                    <Calendar class="h-3 w-3" />
                                    Created: {{ course.created_at }}
                                </p>
                                <p v-if="course.finished_at" class="flex items-center gap-1 text-green-600 font-medium">
                                    <CheckCircle2 class="h-3 w-3" />
                                    Finished: {{ course.finished_at }}
                                </p>
                            </div>

                            <div class="flex flex-col gap-2 pt-3 border-t border-gray-100">
                                <div class="text-xs font-semibold" :class="course.enrollment_open ? 'text-green-700' : 'text-red-600'">
                                    Enrollment: {{ course.enrollment_open ? 'Open' : 'Closed' }}
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        class="border-green-500 text-green-600 hover:bg-green-50"
                                        @click="viewCourse(course)"
                                    >
                                        <Eye class="h-3.5 w-3.5 mr-1.5" />
                                        View
                                    </Button>
                                    <Button
                                        size="sm"
                                        class="bg-green-600 text-white hover:bg-green-700"
                                        :disabled="course.enrollment_open"
                                        @click="toggleEnrollment(course.id, true)"
                                    >
                                        Open
                                    </Button>
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        class="border-red-500 text-red-600 hover:bg-red-50 disabled:opacity-50"
                                        :disabled="!course.enrollment_open"
                                        @click="toggleEnrollment(course.id, false)"
                                    >
                                        Close
                                    </Button>
                                </div>
                            </div>
                        </div>
                    </article>
                </section>

                <!-- Empty State -->
                <section
                    v-else-if="props.finishedCourses.length === 0"
                    class="rounded-3xl border border-gray-200 bg-white p-12 shadow-sm text-center"
                >
                    <div class="flex flex-col items-center gap-4">
                        <div class="flex h-16 w-16 items-center justify-center rounded-full bg-green-100">
                            <CheckCircle2 class="h-8 w-8 text-green-600" />
                        </div>
                        <div class="space-y-2">
                            <h3 class="text-lg font-semibold text-gray-900">No finished courses</h3>
                            <p class="text-sm text-gray-500">
                                You haven't finished any courses yet. Mark your approved courses as finished when they're complete.
                            </p>
                        </div>
                    </div>
                </section>

                <!-- No Results for Selected Category -->
                <section
                    v-else
                    class="rounded-3xl border border-gray-200 bg-white p-12 shadow-sm text-center"
                >
                    <div class="flex flex-col items-center gap-4">
                        <div class="flex h-16 w-16 items-center justify-center rounded-full bg-orange-100">
                            <Filter class="h-8 w-8 text-orange-600" />
                        </div>
                        <div class="space-y-2">
                            <h3 class="text-lg font-semibold text-gray-900">No courses found</h3>
                            <p class="text-sm text-gray-500">
                                No finished courses match the selected category filter
                            </p>
                        </div>
                        <Button
                            variant="outline"
                            class="mt-4 border-green-600 text-green-700 hover:bg-green-600 hover:text-white"
                            @click="selectedCategory = null"
                        >
                            Show All Courses
                        </Button>
                    </div>
                </section>
            </div>
        </div>

        <!-- Course Details Modal -->
        <div
            v-if="showCourseDetails && selectedCourse"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/30 px-4"
            @click.self="closeCourseDetails"
        >
            <div
                class="w-full max-w-4xl rounded-3xl border border-green-200/80 bg-white/95 p-8 shadow-[0_24px_60px_rgba(15,118,110,0.45)] max-h-[90vh] overflow-y-auto"
            >
                <header class="mb-6 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <BookOpen class="h-6 w-6 text-green-600" />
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
                    <div class="relative h-64 w-full rounded-2xl overflow-hidden bg-gradient-to-br from-green-100 to-green-200">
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
                            <BookOpen class="h-24 w-24 text-green-400" />
                        </div>
                        <!-- Status Badge -->
                        <div class="absolute top-4 left-4">
                            <span class="inline-block rounded-lg px-4 py-2 text-sm font-semibold uppercase border-2 bg-white/90 backdrop-blur-sm text-green-700 border-green-300">
                                {{ selectedCourse.status }}
                            </span>
                        </div>
                    </div>

                    <!-- Course Information -->
                    <div class="grid gap-6 md:grid-cols-2">
                        <div class="space-y-4">
                            <div>
                                <label class="text-sm font-semibold text-gray-600 uppercase tracking-wide">Course Title</label>
                                <h3 class="text-2xl font-bold text-gray-900 mt-2">
                                    {{ selectedCourse.title }}
                                </h3>
                            </div>

                            <div v-if="selectedCourse.category">
                                <label class="text-sm font-semibold text-gray-600 uppercase tracking-wide">Category</label>
                                <p class="text-lg text-emerald-600 font-medium mt-2">
                                    {{ selectedCourse.category }}
                                </p>
                            </div>

                            <div>
                                <label class="text-sm font-semibold text-gray-600 uppercase tracking-wide">Description</label>
                                <p class="text-gray-700 mt-2 leading-relaxed">
                                    {{ selectedCourse.description || 'No description provided.' }}
                                </p>
                            </div>
                        </div>

                        <div class="space-y-4">
                            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                                <div class="mb-4">
                                    <label class="text-sm font-semibold text-gray-600 uppercase tracking-wide">
                                        Statistics
                                    </label>
                                </div>
                                <div class="mt-4 space-y-3">
                                    <div class="flex items-center justify-between">
                                        <span class="flex items-center gap-2 text-sm text-gray-600">
                                            <BookOpen class="h-4 w-4 text-emerald-600" />
                                            Lessons
                                        </span>
                                        <span class="text-lg font-semibold text-gray-900">
                                            {{ selectedCourse.lessons_count || 0 }}
                                        </span>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <span class="flex items-center gap-2 text-sm text-gray-600">
                                            <Users class="h-4 w-4 text-sky-600" />
                                            Students
                                        </span>
                                        <span class="text-lg font-semibold text-gray-900">
                                            {{ studentsCountWithoutCertificates }}/{{ selectedCourse.max_students || 30 }}
                                    </span>
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        class="border-green-200 text-green-700 hover:bg-green-50"
                                        @click="showEnrolledList = true"
                                    >
                                        <Eye class="h-4 w-4 mr-1" />
                                        View
                                    </Button>
                                    </div>
                                </div>
                            </div>

                            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                                <div class="mb-4">
                                    <label class="text-sm font-semibold text-gray-600 uppercase tracking-wide">
                                        Dates
                                    </label>
                                </div>
                                <div class="mt-4 space-y-3">
                                    <div v-if="selectedCourse.created_at" class="flex items-center justify-between">
                                        <span class="flex items-center gap-2 text-sm text-gray-600">
                                            <Calendar class="h-4 w-4 text-gray-500" />
                                            Created
                                        </span>
                                        <span class="text-sm font-medium text-gray-900">
                                            {{ selectedCourse.created_at }}
                                        </span>
                                    </div>
                                    <div v-if="selectedCourse.finished_at" class="flex items-center justify-between">
                                        <span class="flex items-center gap-2 text-sm text-gray-600">
                                            <CheckCircle2 class="h-4 w-4 text-green-600" />
                                            Finished
                                        </span>
                                        <span class="text-sm font-medium text-green-700">
                                            {{ selectedCourse.finished_at }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                                <div class="mb-4">
                                    <label class="text-sm font-semibold text-gray-600 uppercase tracking-wide">
                                        Enrollment Status
                                    </label>
                                </div>
                                <div class="mt-4">
                                    <span
                                        class="inline-block px-4 py-2 rounded-lg text-sm font-semibold"
                                        :class="selectedCourse.enrollment_open ? 'bg-green-100 text-green-700 border border-green-300' : 'bg-red-100 text-red-700 border border-red-300'"
                                    >
                                        {{ selectedCourse.enrollment_open ? 'Open' : 'Closed' }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Completed Students Section -->
                    <div class="rounded-xl border border-green-200 bg-green-50/50 p-6">
                        <div class="mb-4 flex items-center gap-2">
                            <CheckCircle2 class="h-5 w-5 text-green-600" />
                            <label class="text-sm font-semibold text-gray-700 uppercase tracking-wide">
                                Students Who Completed the Course
                            </label>
                            <span class="ml-auto text-sm font-semibold text-green-700">
                                ({{ completedStudentsWithoutCertificates.length }})
                            </span>
                        </div>
                        <div v-if="completedStudentsWithoutCertificates.length > 0" class="space-y-2 max-h-60 overflow-y-auto">
                            <div
                                v-for="student in completedStudentsWithoutCertificates"
                                :key="student.id"
                                class="flex items-center gap-3 rounded-lg border border-green-200 bg-white p-3"
                            >
                                <Avatar class="h-10 w-10">
                                    <AvatarImage v-if="student.avatar" :src="student.avatar" :alt="student.name" />
                                    <AvatarFallback class="bg-green-100 text-green-700">
                                        {{ getInitialsFn(student.name) }}
                                    </AvatarFallback>
                                </Avatar>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-semibold text-gray-900 truncate">
                                        {{ student.name }}
                                    </p>
                                    <p class="text-xs text-gray-600 truncate">
                                        {{ student.email }}
                                    </p>
                                </div>
                                <div class="flex items-center gap-2 text-sm text-green-700 shrink-0">
                                    <CheckCircle2 class="h-5 w-5" />
                                    <span v-if="student.average_percentage !== undefined && student.average_percentage !== null">
                                        {{ student.average_percentage }}%
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div v-else class="text-center py-4 text-sm text-gray-500">
                            No students have completed this course yet.
                        </div>
                        <div class="mt-4 border-t border-green-100 pt-3 text-sm text-gray-700">
                            <span class="font-semibold text-green-800">Average score:</span>
                            <span class="ml-2">
                                {{ selectedCourse.average_percentage !== null ? `${selectedCourse.average_percentage}%` : 'N/A' }}
                            </span>
                        </div>
                    </div>

                    <!-- Certificate Students Section -->
                    <div class="rounded-xl border border-blue-200 bg-blue-50/50 p-6">
                        <div class="mb-4 flex items-center gap-2">
                            <BookOpen class="h-5 w-5 text-blue-600" />
                            <label class="text-sm font-semibold text-gray-700 uppercase tracking-wide">
                                Students Who Have Certificates
                            </label>
                            <span class="ml-auto text-sm font-semibold text-blue-700">
                                ({{ selectedCourse.certificate_students?.length || 0 }})
                            </span>
                        </div>
                        <div v-if="selectedCourse.certificate_students && selectedCourse.certificate_students.length > 0" class="space-y-2 max-h-60 overflow-y-auto">
                            <div
                                v-for="student in selectedCourse.certificate_students"
                                :key="student.id"
                                class="flex items-center gap-3 rounded-lg border border-blue-200 bg-white p-3"
                            >
                                <Avatar class="h-10 w-10">
                                    <AvatarImage v-if="student.avatar" :src="student.avatar" :alt="student.name" />
                                    <AvatarFallback class="bg-blue-100 text-blue-700">
                                        {{ getInitialsFn(student.name) }}
                                    </AvatarFallback>
                                </Avatar>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-semibold text-gray-900 truncate">
                                        {{ student.name }}
                                    </p>
                                    <p class="text-xs text-gray-600 truncate">
                                        {{ student.email }}
                                    </p>
                                </div>
                                <div class="flex items-center gap-2 text-sm text-blue-700 shrink-0">
                                    <BookOpen class="h-5 w-5" />
                                    <span v-if="student.average_percentage !== undefined && student.average_percentage !== null">
                                        {{ student.average_percentage }}%
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div v-else class="text-center py-4 text-sm text-gray-500">
                            No students have downloaded certificates yet.
                        </div>
                    </div>

                    <!-- Incomplete Students Modal -->
                    <div
                        v-if="showEnrolledList"
                        class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 px-4"
                        @click.self="showEnrolledList = false"
                    >
                        <div class="w-full max-w-3xl rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl max-h-[80vh] overflow-y-auto">
                            <div class="mb-4 flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <Users class="h-5 w-5 text-slate-600" />
                                    <label class="text-sm font-semibold text-slate-700 uppercase tracking-wide">
                                        Students In Progress ({{ incompleteStudents.length }})
                                    </label>
                                </div>
                                <Button
                                    size="sm"
                                    variant="outline"
                                    class="border-slate-200 text-slate-700 hover:bg-slate-50"
                                    @click="showEnrolledList = false"
                                >
                                    Close
                                </Button>
                            </div>
                            <div
                                v-if="incompleteStudents.length > 0"
                                class="space-y-2"
                            >
                                <div
                                    v-for="student in incompleteStudents"
                                    :key="student.id"
                                    class="flex items-center gap-3 rounded-lg border border-slate-200 bg-slate-50 p-3"
                                >
                                    <Avatar class="h-10 w-10">
                                        <AvatarImage v-if="student.avatar" :src="student.avatar" :alt="student.name" />
                                        <AvatarFallback class="bg-slate-200 text-slate-700">
                                            {{ getInitialsFn(student.name) }}
                                        </AvatarFallback>
                                    </Avatar>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-sm font-semibold text-slate-900 truncate">
                                            {{ student.name }}
                                        </p>
                                        <p class="text-xs text-slate-600 truncate">
                                            {{ student.email }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <div v-else class="text-center py-6 text-sm text-slate-500">
                                No students in progress.
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-6 flex items-center justify-end gap-3">
                    <Button
                        type="button"
                        variant="outline"
                        class="px-4"
                        @click="closeCourseDetails"
                    >
                        Close
                    </Button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

