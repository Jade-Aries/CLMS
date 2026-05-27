<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import {
    BookOpen,
    GraduationCap,
    FileText,
    Video,
    ClipboardList,
    Calendar,
    Clock,
    User,
    Mail,
    X,
    CheckCircle2,
    Eye,
    Award,
    ArrowLeft,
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

interface QuizSubmission {
    score: number;
    total_questions: number;
    percentage: number;
}

interface Quiz {
    id: number;
    title: string;
    description?: string | null;
    time_limit: number | null;
    created_at?: string;
    submission?: QuizSubmission | null;
}

interface Lesson {
    id: number;
    title: string;
    description?: string;
    has_video?: boolean;
    has_module?: boolean;
    video_url?: string | null;
    module_url?: string | null;
    video_name?: string | null;
    module_name?: string | null;
    is_published: boolean;
    created_at?: string;
    is_completed?: boolean;
    quizzes?: Quiz[];
}

interface Course {
    id: number;
    title: string;
    description?: string;
    category?: string;
    status?: string;
    image: string | null;
    teacher?: {
        id: number;
        name: string;
        email: string;
        avatar?: string | null;
    };
    lessons: Lesson[];
    created_at?: string;
    canPrintCertificate?: boolean;
    certificateMessage?: string | null;
    averagePercentage?: number | null;
    allQuizzesCompleted?: boolean;
    enrollmentStatus?: string;
    isPending?: boolean;
    isComplete?: boolean;
}

interface Props {
    course: Course;
}

const props = defineProps<Props>();

const page = usePage();
const user = computed(() => page.props.auth?.user);
const userName = computed(() => user.value?.name || 'Student');
const { getInitials: getInitialsFn } = useInitials();
const userInitials = computed(() => user.value ? getInitialsFn(user.value.name) : 'S');
const { getInitials } = useInitials();
const selectedLesson = ref<Lesson | null>(null);
const showLessonDetails = ref(false);
const showQuizModal = ref(false);
const selectedLessonForQuiz = ref<Lesson | null>(null);

function getCompletedQuizzesCount(lesson: Lesson): number {
    if (!lesson.quizzes) {
        return 0;
    }
    return lesson.quizzes.filter((quiz) => Boolean(quiz.submission)).length;
}

function openLessonDetails(lesson: Lesson): void {
    // Prevent opening lesson details if enrollment is pending
    if (props.course.isPending) {
        return;
    }
    selectedLesson.value = lesson;
    showLessonDetails.value = true;
}

function closeLessonDetails(): void {
    showLessonDetails.value = false;
    selectedLesson.value = null;
}

function openQuizModal(lesson: Lesson): void {
    // Prevent opening quiz modal if enrollment is pending
    if (props.course.isPending) {
        return;
    }
    selectedLessonForQuiz.value = lesson;
    showQuizModal.value = true;
}

function closeQuizModal(): void {
    showQuizModal.value = false;
    selectedLessonForQuiz.value = null;
}

function openVideoFile(url: string | null | undefined): void {
    if (url) {
        window.open(url, '_blank');
    }
}

function openModuleFile(url: string | null | undefined): void {
    if (url) {
        window.open(url, '_blank');
    }
}
</script>

<template>
    <AppLayout>
        <Head :title="course.title" />

        <!-- Navbar -->
        <nav class="absolute top-0 left-0 right-0 z-50 border-b border-green-200 bg-white/80 backdrop-blur-sm">
            <div class="mx-auto flex h-auto min-h-16 max-w-7xl items-center justify-between px-6 py-3">
                <div class="flex items-center gap-3">
                    <SidebarTrigger class="shrink-0 text-slate-700 hover:text-emerald-700 hover:bg-emerald-50" />
                    <Button
                        variant="ghost"
                        size="sm"
                        class="border-slate-300 text-slate-700 hover:bg-slate-50 -ml-2"
                        @click="router.visit('/student/my-courses')"
                    >
                        <ArrowLeft class="h-4 w-4 mr-2" />
                        My Courses
                    </Button>
                    <BookOpen class="h-5 w-5 text-green-700" />
                    <div class="flex flex-col">
                        <div class="flex items-center gap-3">
                            <h2 class="text-lg font-semibold text-green-800">{{ course.title }}</h2>
                            <span v-if="course.isComplete" class="inline-flex items-center gap-1.5 text-xs font-semibold text-green-700 bg-green-50 px-2.5 py-1 rounded border border-green-200">
                                <CheckCircle2 class="h-3.5 w-3.5" />
                                Complete
                            </span>
                        </div>
                        <span v-if="course.category" class="text-sm font-medium text-emerald-600 bg-emerald-50 px-3 py-1 rounded w-fit mt-1">
                            {{ course.category }}
                        </span>
                    </div>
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
            <div class="container mx-auto px-4 py-8 max-w-7xl">
                <!-- Pending Enrollment Warning -->
                <div v-if="course.isPending" class="mb-6 rounded-xl border border-yellow-300 bg-yellow-50 p-4">
                    <div class="flex items-start gap-3">
                        <div class="flex-shrink-0">
                            <div class="rounded-full bg-yellow-100 p-2">
                                <CheckCircle2 class="h-5 w-5 text-yellow-600" />
                            </div>
                        </div>
                        <div class="flex-1">
                            <h3 class="text-sm font-semibold text-yellow-800 mb-1">Enrollment Pending</h3>
                            <p class="text-sm text-yellow-700">
                                Your enrollment request is pending approval. You can view the course overview, but you cannot access lesson content or take quizzes until your enrollment is approved.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Course Header Card -->
                <div class="mb-8 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                    <div class="flex flex-col md:flex-row gap-6">
                        <img
                            v-if="course.image"
                            :src="course.image"
                            :alt="course.title"
                            class="w-full md:w-64 h-48 rounded-xl object-cover"
                        />
                        <div class="flex-1">
                            <p v-if="course.description" class="text-slate-600 mb-4">{{ course.description }}</p>
                            <div v-if="course.created_at" class="flex items-center gap-2 text-sm text-slate-500">
                                <Calendar class="h-4 w-4" />
                                Created {{ course.created_at }}
                            </div>
                        </div>
                    </div>
                </div>

            <div class="grid gap-8 lg:grid-cols-3">
                <!-- Main Content -->
                <div class="lg:col-span-2">
                    <h2 class="text-xl font-semibold text-slate-900 mb-4">Lessons</h2>
                    <div v-if="course.lessons.length > 0" class="space-y-4">
                            <div
                                v-for="lesson in course.lessons"
                                :key="lesson.id"
                                class="rounded-xl border border-gray-200 bg-white p-6 transition-all duration-300"
                                :class="course.isPending ? 'opacity-60 cursor-not-allowed' : 'hover:shadow-md hover:border-green-500 hover:-translate-y-1 cursor-pointer'"
                                @click="!course.isPending && openLessonDetails(lesson)"
                            >
                                <div class="flex items-start justify-between">
                                    <div class="flex-1">
                                        <h3 class="text-lg font-semibold text-slate-900 mb-2">{{ lesson.title }}</h3>
                                        <p v-if="lesson.description" class="text-sm text-slate-600 line-clamp-2 mb-3">
                                            {{ lesson.description }}
                                        </p>
                                        <div class="flex items-center gap-4 text-xs text-slate-500">
                                            <span v-if="lesson.has_video" class="flex items-center gap-1">
                                                <Video class="h-3.5 w-3.5" />
                                                Video
                                            </span>
                                            <span v-if="lesson.has_module" class="flex items-center gap-1">
                                                <FileText class="h-3.5 w-3.5" />
                                                Module
                                            </span>
                                            <span v-if="lesson.quizzes && lesson.quizzes.length > 0" class="flex items-center gap-1">
                                                <ClipboardList class="h-3.5 w-3.5" />
                                                {{ lesson.quizzes.length }} quiz{{ lesson.quizzes.length > 1 ? 'zes' : '' }}
                                            </span>
                                            <span
                                                v-if="lesson.quizzes && lesson.quizzes.length > 0"
                                                class="flex items-center gap-1 text-green-700 font-medium"
                                            >
                                                <CheckCircle2 class="h-3.5 w-3.5" />
                                                {{ getCompletedQuizzesCount(lesson) }}/{{ lesson.quizzes.length }} completed
                                            </span>
                                        </div>
                                    </div>
                                    <div class="flex flex-col items-end gap-2">
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            :disabled="course.isPending"
                                            class="border-green-500 text-green-700 hover:bg-green-50 disabled:opacity-50 disabled:cursor-not-allowed"
                                            @click.stop="openLessonDetails(lesson)"
                                        >
                                            <Eye class="h-3.5 w-3.5 mr-1" />
                                            View
                                        </Button>
                                        <div class="flex flex-col items-end gap-2">
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                :disabled="course.isPending"
                                                class="border-blue-500 text-blue-700 hover:bg-blue-50 disabled:opacity-50 disabled:cursor-not-allowed"
                                                @click.stop="openQuizModal(lesson)"
                                            >
                                                <ClipboardList class="h-3.5 w-3.5 mr-1" />
                                                Quiz
                                            </Button>
                                            <div v-if="lesson.quizzes && lesson.quizzes.length > 0 && lesson.quizzes.some(q => q.submission)" class="flex items-center gap-1 text-green-600 text-sm font-medium">
                                                <CheckCircle2 class="h-4 w-4" />
                                                Done
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <div v-else class="text-center py-12 text-slate-500">
                        <BookOpen class="h-12 w-12 mx-auto mb-4 text-slate-300" />
                        <p>No lessons available yet.</p>
                    </div>
                </div>

                <!-- Sidebar -->
                <div class="lg:col-span-1">
                    <div class="h-8 mb-4"></div>
                    <!-- Teacher Info -->
                    <div v-if="course.teacher" class="rounded-xl border border-gray-200 bg-white p-6 mb-6 hover:border-green-500 hover:-translate-y-1 hover:shadow-lg transition-all duration-300">
                        <h3 class="text-lg font-semibold text-slate-900 mb-4 flex items-center gap-2">
                            <GraduationCap class="h-5 w-5 text-emerald-600" />
                            Teacher Information
                        </h3>
                        <div class="flex items-center gap-3 mb-4">
                            <Avatar class="h-12 w-12">
                                <AvatarImage v-if="course.teacher?.avatar" :src="course.teacher.avatar" :alt="course.teacher.name" />
                                <AvatarFallback class="bg-emerald-100 text-emerald-700">
                                    {{ getInitials(course.teacher.name) }}
                                </AvatarFallback>
                            </Avatar>
                            <div>
                                <p class="font-semibold text-slate-900">{{ course.teacher.name }}</p>
                                <p class="text-sm text-slate-600 flex items-center gap-1">
                                    <Mail class="h-3.5 w-3.5" />
                                    {{ course.teacher.email }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Course Stats -->
                    <div class="rounded-xl border border-gray-200 bg-white p-6 mb-6 hover:border-green-500 hover:-translate-y-1 hover:shadow-lg transition-all duration-300">
                        <h3 class="text-lg font-semibold text-slate-900 mb-4">Course Statistics</h3>
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-sm text-slate-600">Total Lessons</span>
                                <span class="font-semibold text-slate-900">{{ course.lessons.length }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-sm text-slate-600">Total Quizzes</span>
                                <span class="font-semibold text-slate-900">
                                    {{ course.lessons.reduce((total, lesson) => total + (lesson.quizzes?.length || 0), 0) }}
                                </span>
                            </div>
                            <div v-if="course.allQuizzesCompleted && course.averagePercentage !== null && course.averagePercentage !== undefined" class="flex items-center justify-between pt-3 border-t border-gray-100">
                                <span class="text-sm text-slate-600">Average Score</span>
                                <span class="font-semibold text-lg" :class="(course.averagePercentage ?? 0) >= 75 ? 'text-green-600' : 'text-orange-600'">
                                    {{ course.averagePercentage }}%
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Certificate Section -->
                    <div class="rounded-xl border border-gray-200 bg-white p-6 hover:border-green-500 hover:-translate-y-1 hover:shadow-lg transition-all duration-300">
                        <h3 class="text-lg font-semibold text-slate-900 mb-4 flex items-center gap-2">
                            <Award class="h-5 w-5 text-yellow-600" />
                            Certificate
                        </h3>
                        <div v-if="course.canPrintCertificate" class="space-y-3">
                            <p class="text-sm text-slate-600">
                                Congratulations! You've completed all quizzes with an average of 75% or higher.
                            </p>
                            <Button
                                class="w-full bg-yellow-600 text-white hover:bg-yellow-700"
                                @click="router.visit(`/student/courses/${course.id}/certificate`)"
                            >
                                <Award class="h-4 w-4 mr-2" />
                                Download PDF
                            </Button>
                        </div>
                        <div v-else class="space-y-3">
                            <p class="text-sm text-slate-500">
                                {{ course.certificateMessage || 'Complete all quizzes with an average of 75% or higher to receive your certificate.' }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            </div>
        </div>

        <!-- Lesson Details Modal -->
        <div
            v-if="showLessonDetails && selectedLesson"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/35 px-4"
            @click.self="closeLessonDetails"
        >
            <div class="w-full max-w-2xl rounded-3xl border border-green-200 bg-white p-6 shadow-2xl max-h-[90vh] overflow-y-auto">
                <header class="mb-4 flex items-center justify-between">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide">
                                Lesson details
                            </p>
                            <div v-if="selectedLesson.is_completed" class="flex items-center gap-1 text-green-600 text-sm font-medium">
                                <CheckCircle2 class="h-4 w-4" />
                                Done
                            </div>
                        </div>
                        <h2 class="text-lg font-semibold text-slate-900">
                            {{ selectedLesson.title }}
                        </h2>
                        <p v-if="selectedLesson.created_at" class="text-xs text-gray-400">
                            Created {{ selectedLesson.created_at }}
                        </p>
                    </div>
                    <button
                        type="button"
                        class="rounded-full p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                        @click="closeLessonDetails"
                    >
                        <X class="h-4 w-4" />
                    </button>
                </header>

                <div class="space-y-4">
                    <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                        <label class="text-xs font-semibold text-gray-500 uppercase tracking-wide">
                            Description
                        </label>
                        <p class="mt-2 text-sm text-slate-800 leading-relaxed">
                            {{ selectedLesson.description || 'No description provided for this lesson.' }}
                        </p>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 space-y-2">
                            <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide">
                                Video
                            </p>
                            <button
                                v-if="selectedLesson.has_video && selectedLesson.video_url"
                                type="button"
                                class="flex w-full items-center justify-between gap-3 text-left cursor-pointer"
                                @click="openVideoFile(selectedLesson.video_url)"
                            >
                                <span class="text-sm font-medium text-green-700 truncate">
                                    {{ selectedLesson.video_name || 'Video uploaded' }}
                                </span>
                            </button>
                            <p
                                v-else
                                class="text-sm font-medium text-gray-400"
                            >
                                No video uploaded
                            </p>
                        </div>
                        <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 space-y-2">
                            <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide">
                                Module
                            </p>
                            <button
                                v-if="selectedLesson.has_module && selectedLesson.module_url"
                                type="button"
                                class="flex w-full items-center justify-between gap-3 text-left cursor-pointer"
                                @click="openModuleFile(selectedLesson.module_url)"
                            >
                                <span class="text-sm font-medium text-green-700 truncate">
                                    {{ selectedLesson.module_name || 'Module file uploaded' }}
                                </span>
                            </button>
                            <p
                                v-else
                                class="text-sm font-medium text-gray-400"
                            >
                                No module uploaded
                            </p>
                        </div>
                    </div>

                    <!-- Quizzes Section -->
                    <div v-if="selectedLesson.quizzes && selectedLesson.quizzes.length > 0" class="pt-4 border-t border-gray-200">
                        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-3">
                            Quizzes
                        </p>
                        <ul class="space-y-2">
                            <li
                                v-for="quiz in selectedLesson.quizzes"
                                :key="quiz.id"
                                class="flex items-center justify-between gap-3 text-sm text-gray-700"
                            >
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1">
                                        Quiz
                                    </p>
                                    <button
                                        type="button"
                                        :disabled="course.isPending"
                                        class="text-left text-green-700 hover:text-green-800 font-medium hover:underline disabled:opacity-50 disabled:cursor-not-allowed disabled:no-underline"
                                        @click="!course.isPending && router.visit(`/student/quizzes/${quiz.id}`)"
                                    >
                                        {{ quiz.title }}
                                    </button>
                                    <p v-if="quiz.created_at" class="text-xs text-gray-400">
                                        Created {{ quiz.created_at }}
                                    </p>
                                    <div v-if="quiz.submission" class="mt-1 text-xs font-semibold" :class="quiz.submission.percentage >= 70 ? 'text-green-600' : 'text-red-600'">
                                        Score: {{ quiz.submission.score }}/{{ quiz.submission.total_questions }} ({{ quiz.submission.percentage }}%)
                                    </div>
                                </div>
                                <Button
                                    type="button"
                                    :disabled="course.isPending"
                                    class="bg-green-600 text-white hover:bg-green-700 disabled:opacity-50 disabled:cursor-not-allowed"
                                    @click="!course.isPending && router.visit(`/student/quizzes/${quiz.id}`)"
                                >
                                    Take Quiz
                                </Button>
                            </li>
                        </ul>
                    </div>
                </div>

                <div class="mt-4 flex justify-end">
                    <Button
                        type="button"
                        variant="outline"
                        class="border-slate-300 text-slate-700 hover:bg-slate-50"
                        @click="closeLessonDetails"
                    >
                        Close
                    </Button>
                </div>
            </div>
        </div>

        <!-- Quiz Modal -->
        <div
            v-if="showQuizModal && selectedLessonForQuiz"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/35 px-4"
            @click.self="closeQuizModal"
        >
            <div class="w-full max-w-2xl rounded-3xl border border-blue-200 bg-white p-6 shadow-2xl max-h-[90vh] overflow-y-auto">
                <header class="mb-4 flex items-center justify-between">
                    <div class="space-y-1">
                        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide">
                            Quizzes
                        </p>
                        <h2 class="text-lg font-semibold text-slate-900">
                            {{ selectedLessonForQuiz.title }}
                        </h2>
                        <p class="text-xs text-gray-400">
                            {{ selectedLessonForQuiz.quizzes?.length || 0 }} quiz{{ (selectedLessonForQuiz.quizzes?.length || 0) > 1 ? 'zes' : '' }} available
                        </p>
                    </div>
                    <button
                        type="button"
                        class="rounded-full p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                        @click="closeQuizModal"
                    >
                        <X class="h-4 w-4" />
                    </button>
                </header>

                <div v-if="selectedLessonForQuiz.quizzes && selectedLessonForQuiz.quizzes.length > 0" class="space-y-4">
                    <div
                        v-for="quiz in selectedLessonForQuiz.quizzes"
                        :key="quiz.id"
                        class="rounded-xl border border-gray-200 bg-white p-4 hover:shadow-md transition-shadow"
                    >
                        <div class="flex items-start justify-between">
                            <div class="flex-1">
                                <div class="mb-2">
                                    <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1">
                                        Quiz
                                    </p>
                                    <h3 class="text-base font-semibold text-slate-900 mb-1">{{ quiz.title }}</h3>
                                    <p v-if="quiz.description" class="text-sm text-slate-600 mb-2">
                                        {{ quiz.description }}
                                    </p>
                                    <div class="flex items-center gap-4 text-xs text-slate-500">
                                        <span v-if="quiz.time_limit" class="flex items-center gap-1">
                                            <Clock class="h-3.5 w-3.5" />
                                            {{ quiz.time_limit }} min
                                        </span>
                                        <span v-if="quiz.created_at" class="flex items-center gap-1">
                                            <Calendar class="h-3.5 w-3.5" />
                                            Created {{ quiz.created_at }}
                                        </span>
                                    </div>
                                </div>
                                <div v-if="quiz.submission" class="mt-2">
                                    <span
                                        class="text-sm font-semibold"
                                        :class="quiz.submission.percentage >= 70 ? 'text-green-600' : 'text-red-600'"
                                    >
                                        Score: {{ quiz.submission.score }}/{{ quiz.submission.total_questions }} ({{ quiz.submission.percentage }}%)
                                    </span>
                                </div>
                            </div>
                            <div class="flex flex-col items-end gap-2 ml-4">
                                <Button
                                    variant="outline"
                                    size="sm"
                                    :disabled="course.isPending"
                                    class="border-green-500 text-green-700 hover:bg-green-50 disabled:opacity-50 disabled:cursor-not-allowed"
                                    @click="!course.isPending && router.visit(`/student/quizzes/${quiz.id}`)"
                                >
                                    {{ quiz.submission ? 'View Results' : 'Take Quiz' }}
                                </Button>
                                <div v-if="quiz.submission" class="flex items-center gap-1 text-green-600 text-sm font-medium">
                                    <CheckCircle2 class="h-4 w-4" />
                                    Done
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div v-else class="text-center py-12 text-slate-500">
                    <ClipboardList class="h-12 w-12 mx-auto mb-4 text-slate-300" />
                    <p>No quizzes available for this lesson.</p>
                </div>

                <div class="mt-4 flex justify-end">
                    <Button
                        type="button"
                        variant="outline"
                        class="border-slate-300 text-slate-700 hover:bg-slate-50"
                        @click="closeQuizModal"
                    >
                        Close
                    </Button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

