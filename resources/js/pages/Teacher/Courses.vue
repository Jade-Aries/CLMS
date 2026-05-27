<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Form, Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import {
    BookOpen,
    Plus,
    Edit,
    Trash2,
    FileText,
    HelpCircle,
    Activity,
    X,
    Filter,
    Eye,
    Calendar,
    Video,
    ClipboardList,
    Users,
    UserMinus,
    AlertCircle,
    CheckCircle2,
} from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import InputError from '@/components/InputError.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { SidebarTrigger } from '@/components/ui/sidebar';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import UserMenuContent from '@/components/UserMenuContent.vue';
import { useInitials } from '@/composables/useInitials';

interface QuizSummary {
    id: number;
    title: string;
    created_at?: string;
}

interface LessonSummary {
    id: number;
    title: string;
    description?: string;
    is_published: boolean;
    has_video?: boolean;
    has_module?: boolean;
    video_url?: string | null;
    module_url?: string | null;
    video_name?: string | null;
    module_name?: string | null;
    created_at?: string;
    quizzes?: QuizSummary[];
}

interface EnrolledStudent {
    id: number;
    student_id: number;
    student_name: string;
    student_email: string;
    enrolled_at?: string;
}

interface CourseSummary {
        id: number;
        title: string;
    description?: string;
    category?: string;
        status: string;
    image: string | null;
        max_students?: number;
        lessons_count?: number;
        students_count?: number;
    enrolled_students?: EnrolledStudent[];
    lessons?: LessonSummary[];
        created_at?: string;
        updated_at?: string;
        finished_at?: string;
}

interface Props {
    courses: CourseSummary[];
}

const props = defineProps<Props>();

const page = usePage();
const user = computed(() => page.props.auth?.user);
const userName = computed(() => user.value?.name || user.value?.first_name || 'Teacher');
const { getInitials: getInitialsFn } = useInitials();
const userInitials = computed(() => user.value ? getInitialsFn(user.value.name) : 'T');

function getStatusColor(status: string): string {
    return status === 'draft' ? 'text-orange-600' : 'text-green-600';
}

function getStatusBg(status: string): string {
    return status === 'draft' ? 'bg-orange-50 border-orange-200' : 'bg-green-50 border-green-200';
}

const showCreateCourse = ref(false);
const selectedCategory = ref<string | null>(null);
const isCreateButtonClicked = ref(false);
const selectedCourse = ref<CourseSummary | null>(null);
const showCourseDetails = ref(false);
const showLessonModal = ref(false);
const selectedLesson = ref<LessonSummary | null>(null);
const showLessonDetails = ref(false);
const lessonUploadHint = ref('');
const showQuizModal = ref(false);
const showEditCourse = ref(false);
const showStudentsModal = ref(false);
const showMarkFinishedModal = ref(false);
const showDeleteModal = ref(false);
const courseToDelete = ref<CourseSummary | null>(null);

const courseEditForm = useForm({
    description: '' as string,
    max_students: 30 as number,
});

const lessonForm = useForm({
    course_id: null as number | null,
    title: '',
    description: '',
    video: null as File | null,
    module: null as File | null,
});

interface QuestionOption {
    id: number;
    text: string;
    is_correct: boolean;
}

interface Question {
    id: number;
    text: string;
    type: string;
    required: boolean;
    options: QuestionOption[];
}

const quizForm = useForm({
    lesson_id: null as number | null,
    title: '',
    description: '',
    questions: [] as Question[],
    time_limit: null as number | null,
});

let questionIdCounter = 1;
let optionIdCounter = 1;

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
        return props.courses;
    }
    return props.courses.filter((course) => course.category === selectedCategory.value);
});

const totalCourses = computed(() => props.courses.length);

// Watch for courses prop changes and update selectedCourse if it's currently selected
watch(() => props.courses, (newCourses) => {
        if (selectedCourse.value) {
            const updatedCourse = newCourses.find(c => c.id === selectedCourse.value?.id);
            if (updatedCourse) {
                selectedCourse.value = updatedCourse;
            }
        }
}, { deep: true });

function startAddLesson(course: CourseSummary): void {
    selectedCourse.value = course;
    lessonForm.reset();
    lessonForm.course_id = course.id;
    lessonUploadHint.value = '';
    showLessonModal.value = true;
}

function closeLessonModal(): void {
    showLessonModal.value = false;
    lessonForm.clearErrors();
    lessonUploadHint.value = '';
    lessonForm.reset();
    lessonForm.course_id = selectedCourse.value?.id ?? null;
}

function openLessonDetails(lesson: LessonSummary): void {
    selectedLesson.value = lesson;
    showLessonDetails.value = true;
}

function startEditCourse(course: CourseSummary): void {
    if (course.status === 'finished') {
        return;
    }
    selectedCourse.value = course;
    courseEditForm.description = course.description || '';
    courseEditForm.max_students = course.max_students || 30;
    showEditCourse.value = true;
}

function deleteCourse(courseId: number): void {
    const course = props.courses.find((c) => c.id === courseId);
    
    if (!course) {
        return;
    }

    // Check if there are enrolled students
    if ((course.students_count || 0) > 0) {
        courseToDelete.value = course;
        showDeleteModal.value = true;
        return;
    }

    // If no students, show confirmation modal
    courseToDelete.value = course;
    showDeleteModal.value = true;
}

function confirmDeleteCourse(): void {
    if (!courseToDelete.value) {
        return;
    }

    router.delete(`/teacher/courses/${courseToDelete.value.id}`, {
        onSuccess: () => {
            showDeleteModal.value = false;
            courseToDelete.value = null;
            router.reload({ only: ['courses'] });
        },
        onError: (errors) => {
            if (errors.error) {
                alert(errors.error);
            }
        },
    });
}

function cancelDeleteCourse(): void {
    showDeleteModal.value = false;
    courseToDelete.value = null;
}

function unenrollStudent(enrollmentId: number): void {
    if (!selectedCourse.value) {
        return;
    }

    if (!confirm('Are you sure you want to unenroll this student?')) {
        return;
    }

    router.delete(`/teacher/courses/${selectedCourse.value.id}/enrollments/${enrollmentId}`, {
        onSuccess: () => {
            router.reload({ only: ['courses'] });
        },
        onError: (errors) => {
            if (errors.error) {
                alert(errors.error);
            }
        },
    });
}

function closeEditCourse(): void {
    showEditCourse.value = false;
    courseEditForm.clearErrors();
    courseEditForm.reset();
}

function submitCourseEdit(): void {
    if (!selectedCourse.value) {
        return;
    }

    courseEditForm.put(`/teacher/courses/${selectedCourse.value.id}`, {
        onSuccess: () => {
            closeEditCourse();
            router.reload({ only: ['courses'] });
        },
    });
}

function closeLessonDetails(): void {
    showLessonDetails.value = false;
    selectedLesson.value = null;
}

function openQuizModal(lesson: LessonSummary): void {
    if (!selectedCourse.value) {
        return;
    }
    if (selectedCourse.value.status === 'finished') {
        return;
    }
    selectedLesson.value = lesson;
    quizForm.reset();
    quizForm.lesson_id = lesson.id;
    quizForm.questions = [{
        id: questionIdCounter++,
        text: '',
        type: 'multiple_choice',
        required: false,
        options: [
            { id: optionIdCounter++, text: '', is_correct: false },
            { id: optionIdCounter++, text: '', is_correct: false },
        ],
    }];
    showQuizModal.value = true;
}

function closeQuizModal(): void {
    showQuizModal.value = false;
    quizForm.clearErrors();
    quizForm.reset();
    questionIdCounter = 1;
    optionIdCounter = 1;
}

function addQuestion(): void {
    quizForm.questions.push({
        id: questionIdCounter++,
        text: '',
        type: 'multiple_choice',
        required: false,
        options: [
            { id: optionIdCounter++, text: '', is_correct: false },
            { id: optionIdCounter++, text: '', is_correct: false },
        ],
    });
}

function removeQuestion(index: number): void {
    quizForm.questions.splice(index, 1);
}

function addOption(questionIndex: number): void {
    quizForm.questions[questionIndex].options.push({
        id: optionIdCounter++,
        text: '',
        is_correct: false,
    });
}

function removeOption(questionIndex: number, optionIndex: number): void {
    quizForm.questions[questionIndex].options.splice(optionIndex, 1);
}

function submitQuiz(): void {
    if (!quizForm.lesson_id) {
        return;
    }

    // Validate at least one question with options
    const hasValidQuestions = quizForm.questions.some(q => 
        q.text.trim() && q.options.length >= 2 && q.options.some(opt => opt.text.trim())
    );

    if (!hasValidQuestions) {
        return;
    }

    quizForm.post('/teacher/quizzes', {
        onSuccess: () => {
            closeQuizModal();
            // Reload courses to get updated quiz data
            router.reload({ only: ['courses'] });
        },
    });
}

function openModuleFile(): void {
    if (selectedLesson.value?.module_url) {
        window.open(selectedLesson.value.module_url, '_blank');
    }
}

function openVideoFile(): void {
    if (selectedLesson.value?.video_url) {
        window.open(selectedLesson.value.video_url, '_blank');
    }
}

function handleVideoChange(event: Event): void {
    const target = event.target as HTMLInputElement;
    lessonForm.video = target.files?.[0] ?? null;
    lessonUploadHint.value = '';
}

function handleModuleChange(event: Event): void {
    const target = event.target as HTMLInputElement;
    lessonForm.module = target.files?.[0] ?? null;
    lessonUploadHint.value = '';
}

function submitLesson(): void {
    if (!lessonForm.video && !lessonForm.module) {
        lessonUploadHint.value = 'Upload at least one resource (video or module).';
        return;
    }

    if (!lessonForm.course_id) {
        lessonUploadHint.value = 'Missing course information.';
        return;
    }

    lessonForm.post(`/teacher/courses/${lessonForm.course_id}/lessons`, {
        forceFormData: true,
        onSuccess: () => {
            // Create new lesson object from form data
            const newLesson: LessonSummary = {
                id: Date.now(), // Temporary ID until reload
                title: lessonForm.title,
                description: lessonForm.description,
                has_video: !!lessonForm.video,
                has_module: !!lessonForm.module,
                video_url: null,
                module_url: null,
                video_name: lessonForm.video?.name || null,
                module_name: lessonForm.module?.name || null,
                is_published: false,
                created_at: new Date().toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' }),
            };

            // Update selectedCourse with new lesson
            if (selectedCourse.value) {
                if (!selectedCourse.value.lessons) {
                    selectedCourse.value.lessons = [];
                }
                selectedCourse.value.lessons.push(newLesson);
                // Sort lessons by title
                selectedCourse.value.lessons.sort((a, b) => a.title.localeCompare(b.title));
                // Increment lessons count
                selectedCourse.value.lessons_count = (selectedCourse.value.lessons_count || 0) + 1;
            }

            lessonForm.reset();
            lessonUploadHint.value = '';
            showLessonModal.value = false;
            // Reload courses so new lesson appears in statistics + list (background update)
            router.reload({ only: ['courses'] });
        },
    });
}

function markCourseAsFinished(): void {
    if (!selectedCourse.value) {
        return;
    }
    showMarkFinishedModal.value = true;
}

function confirmMarkAsFinished(): void {
    if (!selectedCourse.value) {
        return;
    }

    router.post(`/teacher/courses/${selectedCourse.value.id}/mark-finished`, {}, {
        onSuccess: () => {
            if (selectedCourse.value) {
                selectedCourse.value.status = 'finished';
            }
            showMarkFinishedModal.value = false;
            router.reload({ only: ['courses'] });
        },
    });
}

function cancelMarkAsFinished(): void {
    showMarkFinishedModal.value = false;
}
</script>

<template>
    <AppLayout>
        <Head title="ECOLEARN - My Courses" />

        <!-- Navbar -->
        <nav class="absolute top-0 left-0 right-0 z-50 border-b border-green-200 bg-white/80 backdrop-blur-sm">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-6">
                <div class="flex items-center gap-3">
                    <SidebarTrigger class="shrink-0 text-slate-700 hover:text-emerald-700 hover:bg-emerald-50" />
                    <h2 class="text-lg font-semibold text-green-800">My Courses</h2>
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
                        <h1 class="text-3xl font-bold text-green-800">My Courses</h1>
                        <p class="text-gray-600">Manage your courses</p>
                    </div>
                </section>

                <!-- Stats Section -->
                <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    <!-- Total Courses Card -->
                    <section class="rounded-2xl border border-green-200 bg-white p-6 shadow-sm transition-all duration-200 hover:border-green-500 hover:-translate-y-1 hover:shadow-md">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Total Courses</p>
                                <p class="text-3xl font-bold text-green-800 mt-2">{{ totalCourses }}</p>
                            </div>
                            <div class="flex h-12 w-12 items-center justify-center rounded-full bg-green-100">
                                <BookOpen class="h-6 w-6 text-green-600" />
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
                    
                    <!-- Action Buttons -->
                <div class="flex flex-wrap gap-3">
                        <Button
                            variant="outline"
                        class="border-green-600 text-green-700 hover:bg-green-600 hover:text-white transition-all duration-200 hover:-translate-y-1 hover:shadow-md"
                        @click="showCreateCourse = true; isCreateButtonClicked = true"
                        >
                        <Plus class="h-4 w-4 mr-2" :class="isCreateButtonClicked ? 'text-green-600' : ''" />
                            Create Course
                        </Button>
                    </div>

                <!-- Courses Grid -->
                <section v-if="filteredCourses.length > 0" class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    <article
                        v-for="course in filteredCourses"
                        :key="course.id"
                        class="rounded-2xl border border-gray-200 bg-white overflow-hidden shadow-sm hover:border-green-500 hover:shadow-lg transition-all duration-200 hover:-translate-y-1"
                    >
                        <!-- Course Image Header -->
                        <div class="relative h-48 bg-gradient-to-br from-green-100 to-green-200">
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
                                <BookOpen class="h-16 w-16 text-green-400" />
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
                            
                            <div class="flex items-center gap-4 text-xs text-gray-500 pt-2 border-t border-gray-100">
                                <span class="flex items-center gap-1">
                                    <FileText class="h-3.5 w-3.5" />
                                    {{ course.lessons_count || 0 }} lessons
                                </span>
                                <span class="flex items-center gap-1">
                                    <BookOpen class="h-3.5 w-3.5" />
                                    {{ course.students_count || 0 }}/{{ course.max_students || 30 }} students
                                </span>
                                </div>
                            <div v-if="course.category" class="text-xs">
                                <span class="text-emerald-600 font-medium">
                                    {{ course.category }}
                                </span>
                            </div>

                            <div class="flex items-center gap-2 pt-2 border-t border-gray-100">
                                <Button
                                    variant="outline"
                                    size="sm"
                                    class="flex-1 bg-green-50 border-green-600 text-green-700 hover:bg-green-100"
                                    @click="selectedCourse = course; showCourseDetails = true"
                                >
                                    <Eye class="h-3 w-3 mr-1" />
                                    View
                                </Button>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    :disabled="course.status === 'finished'"
                                    :class="course.status === 'finished' ? 'flex-1 bg-gray-50 border-gray-300 text-gray-400 cursor-not-allowed' : 'flex-1 bg-green-50 border-green-600 text-green-700 hover:bg-green-100'"
                                    @click="startEditCourse(course)"
                                    :title="course.status === 'finished' ? 'Cannot edit finished course' : 'Edit course'"
                                >
                                    <Edit class="h-3 w-3 mr-1" />
                                    Edit
                                </Button>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    class="flex-1 border-red-600 text-red-700 hover:bg-red-50"
                                    @click="deleteCourse(course.id)"
                                >
                                    <Trash2 class="h-3 w-3 mr-1" />
                                    Delete
                                </Button>
                            </div>
                        </div>
                    </article>
                </section>

                <!-- Empty State -->
                <section
                    v-else-if="props.courses.length === 0"
                    class="rounded-3xl border border-gray-200 bg-white p-12 shadow-sm text-center"
                >
                    <div class="flex flex-col items-center gap-4">
                        <div class="flex h-16 w-16 items-center justify-center rounded-full bg-green-100">
                            <BookOpen class="h-8 w-8 text-green-600" />
                        </div>
                        <div class="space-y-2">
                            <h3 class="text-lg font-semibold text-gray-900">No courses yet</h3>
                            <p class="text-sm text-gray-500">
                                Get started by creating your first course
                            </p>
                        </div>
                        <Button
                            variant="outline"
                            class="mt-4 border-green-600 text-green-700 hover:bg-green-600 hover:text-white"
                            @click="showCreateCourse = true"
                        >
                            <Plus class="h-4 w-4 mr-2" />
                            Create Your First Course
                        </Button>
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
                                No courses match the selected category filter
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

        <!-- Create Course Modal -->
        <div
            v-if="showCreateCourse"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/30 px-4"
            @click.self="showCreateCourse = false; isCreateButtonClicked = false"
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

        <!-- Course Details Modal -->
        <div
            v-if="showCourseDetails && selectedCourse"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/30 px-4"
            @click.self="showCourseDetails = false; selectedCourse = null"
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
                        @click="showCourseDetails = false; selectedCourse = null"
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
                            <span
                                class="inline-block rounded-lg px-4 py-2 text-sm font-semibold uppercase border-2 bg-white/90 backdrop-blur-sm"
                                :class="selectedCourse.status === 'approved' ? 'text-green-700 border-green-300' : 'text-orange-700 border-orange-300'"
                            >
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

                            <div>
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
                                    <div class="flex items-center gap-3">
                                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-green-100">
                                            <FileText class="h-5 w-5 text-green-600" />
                                        </div>
                                        <div>
                                            <p class="text-sm text-gray-600">Lessons</p>
                                            <p class="text-xl font-bold text-gray-900">{{ selectedCourse.lessons_count || 0 }}</p>
                                        </div>
                                    </div>
                                    <div class="flex items-center justify-between gap-3 w-full">
                                        <div class="flex items-center gap-3 flex-1">
                                            <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-100">
                                                <BookOpen class="h-5 w-5 text-blue-600" />
                                            </div>
                                            <div>
                                                <p class="text-sm text-gray-600">Students</p>
                                                <p class="text-xl font-bold text-gray-900">{{ selectedCourse.students_count || 0 }}/{{ selectedCourse.max_students || 30 }}</p>
                                            </div>
                                        </div>
                                        <Button
                                            v-if="selectedCourse.enrolled_students && selectedCourse.enrolled_students.length > 0"
                                            variant="outline"
                                            size="sm"
                                            class="shrink-0 border-blue-500 text-blue-700 hover:bg-blue-50"
                                            @click.stop="showStudentsModal = true"
                                        >
                                            <Eye class="h-4 w-4 mr-1" />
                                            View
                                        </Button>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-purple-100">
                                            <Users class="h-5 w-5 text-purple-600" />
                                        </div>
                                        <div>
                                            <p class="text-sm text-gray-600">Max Students</p>
                                            <p class="text-xl font-bold text-gray-900">{{ selectedCourse.max_students || 30 }}</p>
                                        </div>
                                    </div>
                                </div>
                                <div
                                    v-if="selectedCourse?.lessons && selectedCourse.lessons.length > 0"
                                    class="mt-4 rounded-lg border border-dashed border-green-200 bg-white p-3 max-h-48 overflow-y-auto"
                                >
                                    <p class="mb-2 text-xs font-semibold text-gray-500 uppercase tracking-wide">
                                        Lessons created
                                    </p>
                                    <ul v-if="selectedCourse?.lessons && selectedCourse.lessons.length" class="space-y-2">
                                        <li
                                            v-for="lesson in selectedCourse.lessons"
                                            :key="lesson.id"
                                            class="flex items-center justify-between gap-3 text-sm text-gray-700"
                                        >
                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-center gap-2">
                                                    <p class="line-clamp-1 font-medium">{{ lesson.title }}</p>
                                                    <span
                                                        v-if="lesson.quizzes && lesson.quizzes.length > 0"
                                                        class="flex items-center gap-1 text-xs text-blue-600 bg-blue-50 px-2 py-0.5 rounded-full font-medium"
                                                    >
                                                        <ClipboardList class="h-3 w-3" />
                                                        {{ lesson.quizzes.length }} quiz{{ lesson.quizzes.length > 1 ? 'zes' : '' }}
                                                    </span>
                                                </div>
                                                <p class="text-xs text-gray-400">
                                                    {{ lesson.created_at || '' }}
                                                </p>
                                            </div>
                                            <Button
                                                type="button"
                                                variant="outline"
                                                size="sm"
                                                class="shrink-0 border-green-500 text-green-700 hover:bg-green-50 px-2 py-1 text-xs"
                                                @click.stop="openLessonDetails(lesson)"
                                            >
                                                View
                                            </Button>
                                        </li>
                                    </ul>
                                    <p
                                        v-else
                                        class="text-xs text-gray-500"
                                    >
                                        No lessons yet for this course.
                                    </p>
                                </div>
                                <Button
                                    v-if="selectedCourse"
                                    variant="outline"
                                    size="sm"
                                    class="mt-4 w-full border-green-500 text-green-700 hover:bg-green-50"
                                    @click.stop="startAddLesson(selectedCourse)"
                                >
                                    <Plus class="h-4 w-4 mr-1" />
                                    Add Lesson
                                </Button>
                            </div>

                            <div v-if="selectedCourse.created_at" class="rounded-xl border border-gray-200 bg-gray-50 p-4 space-y-3">
                                <div>
                                    <label class="text-sm font-semibold text-gray-600 uppercase tracking-wide">Created</label>
                                    <div class="mt-2 flex items-center gap-2">
                                        <Calendar class="h-4 w-4 text-gray-400" />
                                        <p class="text-gray-700">{{ selectedCourse.created_at }}</p>
                                    </div>
                                </div>
                                <div v-if="selectedCourse.updated_at && selectedCourse.updated_at !== selectedCourse.created_at">
                                    <label class="text-sm font-semibold text-gray-600 uppercase tracking-wide">Updated</label>
                                    <div class="mt-2 flex items-center gap-2">
                                        <Calendar class="h-4 w-4 text-gray-400" />
                                        <p class="text-gray-700">{{ selectedCourse.updated_at }}</p>
                                    </div>
                                </div>
                                <div v-if="selectedCourse.finished_at">
                                    <label class="text-sm font-semibold text-gray-600 uppercase tracking-wide">Course Finished</label>
                                    <div class="mt-2 flex items-center gap-2">
                                        <Calendar class="h-4 w-4 text-gray-400" />
                                        <p class="text-gray-700">{{ selectedCourse.finished_at }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
                        <Button
                            v-if="selectedCourse && selectedCourse.status === 'approved'"
                            type="button"
                            variant="outline"
                            class="border-green-600 text-green-700 hover:bg-green-50 font-semibold"
                            @click="markCourseAsFinished"
                        >
                            ✓ Mark as Finished
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            @click="showCourseDetails = false; selectedCourse = null"
                            class="border-slate-300 text-slate-700 hover:bg-slate-50"
                        >
                            Close
                        </Button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Add Lesson Modal -->
        <div
            v-if="showLessonModal && selectedCourse"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 px-4"
            @click.self="closeLessonModal"
        >
            <div class="w-full max-w-3xl rounded-3xl border border-green-200 bg-white p-6 shadow-2xl">
                <header class="mb-4 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <Video class="h-5 w-5 text-green-600" />
                        <h2 class="text-xl font-semibold text-slate-900">Add New Lesson</h2>
                    </div>
                    <button
                        type="button"
                        class="rounded-full p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                        @click="closeLessonModal"
                    >
                        <X class="h-4 w-4" />
                    </button>
                </header>

                <form class="space-y-6" @submit.prevent="submitLesson">
                    <div class="grid gap-6 md:grid-cols-2">
                        <!-- Left column -->
                        <div class="space-y-4">
                            <div class="grid gap-2">
                                <Label class="text-sm font-semibold text-slate-700">Course</Label>
                                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm font-medium text-slate-700">
                                    {{ selectedCourse.title }}
                                </div>
                                <input type="hidden" name="course_id" :value="selectedCourse.id" />
                            </div>

                            <div class="grid gap-2">
                                <Label class="text-sm font-semibold text-slate-700">Lesson Title *</Label>
                                <Input
                                    v-model="lessonForm.title"
                                    name="lesson_title"
                                    placeholder="Enter lesson title"
                                    required
                                    class="border-green-200 focus:border-green-500"
                                />
                                <InputError :message="lessonForm.errors.title" />
                            </div>

                            <div class="grid gap-2">
                                <Label class="text-sm font-semibold text-slate-700">Lesson Description *</Label>
                                <textarea
                                    v-model="lessonForm.description"
                                    rows="4"
                                    required
                                    placeholder="Describe what students will learn in this lesson"
                                    class="flex w-full rounded-lg border border-green-200 bg-white px-3 py-2 text-sm text-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-green-500"
                                ></textarea>
                                <InputError :message="lessonForm.errors.description" />
                            </div>
                        </div>

                        <!-- Right column -->
                        <div class="space-y-4">
                            <div class="grid gap-2">
                                <Label class="text-sm font-semibold text-slate-700">Upload Video</Label>
                                <input
                                    type="file"
                                    accept="video/mp4,video/quicktime,video/x-msvideo"
                                    class="block w-full text-sm text-slate-500 file:mr-4 file:rounded-md file:border-0 file:bg-green-600 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white hover:file:bg-green-700"
                                    @change="handleVideoChange"
                                />
                                <p class="text-xs text-slate-500">MP4, MOV, AVI files</p>
                                <InputError :message="lessonForm.errors.video" />
                            </div>

                            <div class="grid gap-2">
                                <Label class="text-sm font-semibold text-slate-700">Upload Module</Label>
                                <input
                                    type="file"
                                    accept=".pdf,.doc,.docx,.ppt,.pptx"
                                    class="block w-full text-sm text-slate-500 file:mr-4 file:rounded-md file:border-0 file:bg-blue-600 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white hover:file:bg-blue-700"
                                    @change="handleModuleChange"
                                />
                                <p class="text-xs text-slate-500">PDF, DOC, PPT files</p>
                                <InputError :message="lessonForm.errors.module" />
                            </div>
                        </div>
                    </div>

                    <p v-if="lessonUploadHint" class="text-sm font-medium text-red-600">{{ lessonUploadHint }}</p>

                    <div class="flex items-center justify-end gap-3 border-t border-slate-200 pt-4">
                        <Button
                            type="button"
                            variant="outline"
                            class="border-slate-300 text-slate-700 hover:bg-slate-50"
                            @click="closeLessonModal"
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            class="bg-green-600 text-white hover:bg-green-700"
                            :disabled="lessonForm.processing"
                        >
                            <Plus class="h-4 w-4 mr-2" />
                            {{ lessonForm.processing ? 'Saving...' : 'Add Lesson' }}
                        </Button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Lesson Details Modal -->
        <div
            v-if="showLessonDetails && selectedLesson"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/35 px-4"
            @click.self="closeLessonDetails"
        >
            <div class="w-full max-w-xl rounded-3xl border border-green-200 bg-white p-6 shadow-2xl">
                <header class="mb-4 flex items-center justify-between">
                    <div class="space-y-1">
                        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide">
                            Lesson details
                        </p>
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
                                @click="openVideoFile"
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
                                @click="openModuleFile"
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
                    <div v-if="selectedLesson?.quizzes && selectedLesson.quizzes.length > 0" class="pt-4 border-t border-gray-200">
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
                                        QUIZ
                                    </p>
                                    <button
                                        type="button"
                                        class="text-left text-green-700 hover:text-green-800 font-medium hover:underline"
                                        @click="router.visit(`/teacher/quizzes/${quiz.id}`)"
                                    >
                                        {{ quiz.title }}
                                    </button>
                                    <p v-if="quiz.created_at" class="text-xs text-gray-400">
                                        Created {{ quiz.created_at }}
                                    </p>
                                </div>
                            </li>
                        </ul>
                    </div>

                    <!-- Add Quiz Button -->
                    <div class="pt-4 border-t border-gray-200">
                        <Button
                            type="button"
                            variant="outline"
                            :disabled="selectedCourse?.status === 'finished'"
                            :class="selectedCourse?.status === 'finished' ? 'w-full border-gray-300 text-gray-400 cursor-not-allowed' : 'w-full border-green-500 text-green-700 hover:bg-green-50'"
                            @click="openQuizModal(selectedLesson!)"
                            :title="selectedCourse?.status === 'finished' ? 'Cannot add quiz to finished course' : 'Add quiz'"
                        >
                            <ClipboardList class="h-4 w-4 mr-2" />
                            Add Quiz
                        </Button>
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

        <!-- Add Quiz Modal -->
        <div
            v-if="showQuizModal && selectedLesson && selectedCourse"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 px-4"
            @click.self="closeQuizModal"
        >
            <div class="w-full max-w-4xl rounded-3xl border border-green-200 bg-white p-6 shadow-2xl max-h-[90vh] overflow-y-auto">
                <header class="mb-4 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <ClipboardList class="h-5 w-5 text-green-600" />
                        <h2 class="text-xl font-semibold text-slate-900">Add Quiz to Lesson</h2>
                    </div>
                    <button
                        type="button"
                        class="rounded-full p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                        @click="closeQuizModal"
                    >
                        <X class="h-4 w-4" />
                    </button>
                </header>

                <form class="space-y-6" @submit.prevent="submitQuiz">
                    <div class="grid gap-6 md:grid-cols-2">
                        <!-- Left column -->
                        <div class="space-y-4">
                            <div class="grid gap-2">
                                <Label class="text-sm font-semibold text-slate-700">Course</Label>
                                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm font-medium text-slate-700">
                                    {{ selectedCourse.title }}
                                </div>
                            </div>

                            <div class="grid gap-2">
                                <Label class="text-sm font-semibold text-slate-700">Lesson</Label>
                                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm font-medium text-slate-700">
                                    {{ selectedLesson.title }}
                                </div>
                                <input type="hidden" name="lesson_id" :value="selectedLesson.id" />
                            </div>

                            <div class="grid gap-2">
                                <Label class="text-sm font-semibold text-slate-700">Quiz Title *</Label>
                                <Input
                                    v-model="quizForm.title"
                                    name="quiz_title"
                                    placeholder="Enter quiz title"
                                    required
                                    class="border-green-200 focus:border-green-500"
                                />
                                <InputError :message="quizForm.errors.title" />
                            </div>

                            <div class="grid gap-2">
                                <Label class="text-sm font-semibold text-slate-700">Description</Label>
                                <textarea
                                    v-model="quizForm.description"
                                    name="quiz_description"
                                    placeholder="Enter quiz description (optional)"
                                    rows="3"
                                    class="rounded-lg border border-green-200 bg-white px-3 py-2 text-sm text-slate-700 focus:border-green-500 focus:outline-none focus:ring-1 focus:ring-green-500"
                                ></textarea>
                                <InputError :message="quizForm.errors.description" />
                            </div>

                            <!-- Questions Section -->
                            <div class="space-y-4">
                                <div class="flex items-center justify-between">
                                    <Label class="text-sm font-semibold text-slate-700">Questions</Label>
                                </div>

                                <div
                                    v-for="(question, questionIndex) in quizForm.questions"
                                    :key="question.id"
                                    class="rounded-lg border border-gray-200 bg-gray-50 p-4 space-y-3"
                                >
                                    <div class="flex items-start gap-2">
                                        <Input
                                            v-model="question.text"
                                            :placeholder="`Question ${questionIndex + 1} text`"
                                            class="flex-1 border-green-200 focus:border-green-500"
                                        />
                                        <button
                                            type="button"
                                            class="text-red-500 hover:text-red-700 p-1"
                                            @click="removeQuestion(questionIndex)"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </button>
                                    </div>

                                    <div class="flex items-center gap-3">
                                        <span class="text-xs font-medium text-green-700 bg-green-50 px-2 py-1 rounded">
                                            Multiple choice
                                        </span>
                                    </div>

                                    <div class="space-y-2">
                                        <div
                                            v-for="(option, optionIndex) in question.options"
                                            :key="option.id"
                                            class="flex items-center gap-2"
                                        >
                                            <input
                                                type="radio"
                                                :name="`question-${question.id}`"
                                                :checked="option.is_correct"
                                                @change="question.options.forEach((o, i) => o.is_correct = i === optionIndex)"
                                                class="h-4 w-4 text-green-600 focus:ring-green-500"
                                            />
                                            <Input
                                                v-model="option.text"
                                                placeholder="Option text"
                                                class="flex-1 border-green-200 focus:border-green-500"
                                            />
                                            <button
                                                type="button"
                                                class="text-red-500 hover:text-red-700 p-1"
                                                @click="removeOption(questionIndex, optionIndex)"
                                            >
                                                <Trash2 class="h-4 w-4" />
                                            </button>
                                        </div>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            class="border-green-500 text-green-700 hover:bg-green-50 text-xs"
                                            @click="addOption(questionIndex)"
                                        >
                                            <Plus class="h-3 w-3 mr-1" />
                                            Add option
                                        </Button>
                                    </div>
                                </div>

                                <!-- Add Question Button at Bottom -->
                                <div class="flex justify-center pt-2">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        class="border-green-500 text-green-700 hover:bg-green-50"
                                        @click="addQuestion"
                                    >
                                        <Plus class="h-3 w-3 mr-1" />
                                        Add Question
                                    </Button>
                                </div>
                            </div>
                        </div>

                        <!-- Right column -->
                        <div class="space-y-4">
                            <div class="grid gap-2">
                                <Label class="text-sm font-semibold text-slate-700">Time Limit (minutes)</Label>
                                <Input
                                    :model-value="quizForm.time_limit?.toString() || ''"
                                    @update:model-value="quizForm.time_limit = $event ? parseInt(String($event)) : null"
                                    type="number"
                                    min="1"
                                    placeholder="Optional"
                                    class="border-green-200 focus:border-green-500"
                                />
                                <InputError :message="quizForm.errors.time_limit" />
                            </div>
                        </div>
                    </div>

                    <InputError :message="quizForm.errors.questions" />

                    <div class="flex items-center justify-end gap-3 border-t border-slate-200 pt-4">
                        <Button
                            type="button"
                            variant="outline"
                            class="border-slate-300 text-slate-700 hover:bg-slate-50"
                            @click="closeQuizModal"
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            class="bg-green-600 text-white hover:bg-green-700"
                            :disabled="quizForm.processing"
                        >
                            <Plus class="h-4 w-4 mr-2" />
                            {{ quizForm.processing ? 'Saving...' : 'Add Quiz' }}
                        </Button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Edit Course Modal -->
        <div
            v-if="showEditCourse && selectedCourse"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/30 px-4 py-8 overflow-y-auto"
            @click.self="closeEditCourse"
        >
            <div
                class="w-full max-w-2xl rounded-3xl border border-green-200/80 bg-white/95 p-8 shadow-[0_24px_60px_rgba(15,118,110,0.45)] my-auto"
            >
                <header class="mb-6 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <Edit class="h-6 w-6 text-green-600" />
                        <h2 class="text-2xl font-semibold text-slate-900">
                            Edit Course
                        </h2>
                    </div>
                    <button
                        type="button"
                        @click="closeEditCourse"
                        class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </header>

                <form @submit.prevent="submitCourseEdit" class="space-y-6">
                    <!-- Description Field -->
                    <div class="grid gap-2">
                        <Label for="edit_description" class="text-sm font-semibold text-slate-700">
                            Description
                        </Label>
                        <textarea
                            id="edit_description"
                            v-model="courseEditForm.description"
                            :disabled="selectedCourse?.status === 'finished'"
                            rows="4"
                            placeholder="Enter course description"
                            :class="selectedCourse?.status === 'finished' ? 'w-full rounded-lg border border-gray-200 px-3 py-2 text-sm bg-gray-50 text-gray-400 cursor-not-allowed' : 'w-full rounded-lg border border-green-200 px-3 py-2 text-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-500/20'"
                        />
                        <InputError :message="courseEditForm.errors.description" />
                    </div>

                    <!-- Enrolled Students Section -->
                    <div class="grid gap-2">
                        <Label class="text-sm font-semibold text-slate-700">
                            Enrolled Students ({{ selectedCourse.enrolled_students?.length || 0 }})
                        </Label>
                        <div
                            v-if="selectedCourse.enrolled_students && selectedCourse.enrolled_students.length > 0"
                            class="rounded-lg border border-slate-200 bg-slate-50 p-4 max-h-64 overflow-y-auto space-y-2"
                        >
                            <div
                                v-for="student in selectedCourse.enrolled_students"
                                :key="student.id"
                                class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 bg-white p-3"
                            >
                                <div class="flex-1 min-w-0">
                                    <p class="font-medium text-slate-900 truncate">{{ student.student_name }}</p>
                                    <p class="text-xs text-slate-500 truncate">{{ student.student_email }}</p>
                                    <p v-if="student.enrolled_at" class="text-xs text-slate-400 mt-1">
                                        Enrolled: {{ student.enrolled_at }}
                                    </p>
                                </div>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    class="shrink-0 border-red-500 text-red-700 hover:bg-red-50"
                                    @click="unenrollStudent(student.id)"
                                    title="Unenroll student"
                                >
                                    <UserMinus class="h-4 w-4" />
                                </Button>
                            </div>
                        </div>
                        <p
                            v-else
                            class="text-sm text-slate-500 italic"
                        >
                            No students enrolled yet.
                        </p>
                    </div>

                    <!-- Max Students Field -->
                    <div class="grid gap-2">
                        <Label for="edit_max_students" class="text-sm font-semibold text-slate-700">
                            Maximum Students
                        </Label>
                        <Input
                            id="edit_max_students"
                            v-model.number="courseEditForm.max_students"
                            :disabled="selectedCourse?.status === 'finished'"
                            type="number"
                            min="1"
                            max="1000"
                            placeholder="Enter maximum number of students"
                            :class="selectedCourse?.status === 'finished' ? 'border-gray-200 bg-gray-50 text-gray-400 cursor-not-allowed' : 'border-green-200 focus:border-green-500'"
                        />
                        <p class="text-xs text-slate-500">
                            Current enrollment: {{ selectedCourse.students_count || 0 }} students. Cannot set below this number.
                        </p>
                        <InputError :message="courseEditForm.errors.max_students" />
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
                        <Button
                            type="button"
                            variant="outline"
                            @click="closeEditCourse"
                            class="border-slate-300 text-slate-700 hover:bg-slate-50"
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            :disabled="courseEditForm.processing || selectedCourse?.status === 'finished'"
                            :class="selectedCourse?.status === 'finished' ? 'bg-gray-400 text-white cursor-not-allowed' : 'bg-green-600 text-white hover:bg-green-700'"
                        >
                            <Edit class="h-4 w-4 mr-2" />
                            {{ courseEditForm.processing ? 'Updating...' : 'Update Course' }}
                        </Button>
                    </div>
                </form>
            </div>
        </div>

        <!-- View Students Modal -->
        <div
            v-if="showStudentsModal && selectedCourse"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/30 px-4 py-8 overflow-y-auto"
            @click.self="showStudentsModal = false"
        >
            <div
                class="w-full max-w-2xl rounded-3xl border border-blue-200/80 bg-white/95 p-8 shadow-[0_24px_60px_rgba(15,118,110,0.45)] my-auto"
            >
                <header class="mb-6 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <Users class="h-6 w-6 text-blue-600" />
                        <h2 class="text-2xl font-semibold text-slate-900">
                            Enrolled Students
                        </h2>
                    </div>
                    <button
                        type="button"
                        @click="showStudentsModal = false"
                        class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </header>

                <div class="space-y-4">
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                        <p class="text-sm text-slate-600">
                            Total: <span class="font-semibold text-slate-900">{{ selectedCourse.enrolled_students?.length || 0 }}</span> students enrolled
                        </p>
                    </div>

                    <div
                        v-if="selectedCourse.enrolled_students && selectedCourse.enrolled_students.length > 0"
                        class="space-y-3 max-h-96 overflow-y-auto"
                    >
                        <div
                            v-for="student in selectedCourse.enrolled_students"
                            :key="student.id"
                            class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 bg-white p-4 hover:bg-slate-50 transition-colors"
                        >
                            <div class="flex items-center gap-3 flex-1 min-w-0">
                                <div class="flex h-10 w-10 items-center justify-center rounded-full bg-blue-100 text-blue-700 font-semibold shrink-0">
                                    {{ student.student_name.charAt(0).toUpperCase() }}
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="font-medium text-slate-900 truncate">{{ student.student_name }}</p>
                                    <p class="text-sm text-slate-500 truncate">{{ student.student_email }}</p>
                                    <p v-if="student.enrolled_at" class="text-xs text-slate-400 mt-1">
                                        Enrolled: {{ student.enrolled_at }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div
                        v-else
                        class="rounded-lg border border-slate-200 bg-slate-50 p-8 text-center"
                    >
                        <Users class="h-12 w-12 text-slate-400 mx-auto mb-3" />
                        <p class="text-sm text-slate-500">No students enrolled yet.</p>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-6 mt-6 border-t border-slate-200">
                    <Button
                        type="button"
                        variant="outline"
                        @click="showStudentsModal = false"
                        class="border-slate-300 text-slate-700 hover:bg-slate-50"
                    >
                        Close
                    </Button>
                </div>
            </div>
        </div>

        <!-- Mark as Finished Confirmation Modal -->
        <div
            v-if="showMarkFinishedModal && selectedCourse"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4"
            @click.self="cancelMarkAsFinished"
        >
            <div class="w-full max-w-md rounded-3xl border border-green-200/80 bg-white p-8 shadow-[0_24px_60px_rgba(15,118,110,0.45)]">
                <div class="flex flex-col items-center text-center space-y-4">
                    <!-- Icon -->
                    <div class="flex h-16 w-16 items-center justify-center rounded-full bg-yellow-100">
                        <AlertCircle class="h-8 w-8 text-yellow-600" />
                    </div>

                    <!-- Title -->
                    <div class="space-y-2">
                        <h3 class="text-2xl font-bold text-slate-900">
                            Mark Course as Finished?
                        </h3>
                        <p class="text-sm text-slate-600 leading-relaxed">
                            Are you sure you want to mark <strong class="text-slate-900">{{ selectedCourse.title }}</strong> as finished?
                        </p>
                    </div>

                    <!-- Info Box -->
                    <div class="w-full rounded-xl border border-blue-200 bg-blue-50 p-4 text-left">
                        <div class="flex items-start gap-3">
                            <CheckCircle2 class="h-5 w-5 text-blue-600 mt-0.5 shrink-0" />
                            <div class="space-y-1">
                                <p class="text-sm font-semibold text-blue-900">
                                    What happens next?
                                </p>
                                <p class="text-xs text-blue-700 leading-relaxed">
                                    Students who have completed all quizzes with an average score of 75% or higher will be able to print their certificates.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Warning -->
                    <p class="text-xs text-slate-500">
                        This action cannot be undone. Make sure all course content is complete.
                    </p>

                    <!-- Action Buttons -->
                    <div class="flex items-center gap-3 w-full pt-4">
                        <Button
                            type="button"
                            variant="outline"
                            class="flex-1 border-slate-300 text-slate-700 hover:bg-slate-50"
                            @click="cancelMarkAsFinished"
                        >
                            Cancel
                        </Button>
                        <Button
                            type="button"
                            class="flex-1 bg-green-600 text-white hover:bg-green-700 font-semibold"
                            @click="confirmMarkAsFinished"
                        >
                            <CheckCircle2 class="h-4 w-4 mr-2" />
                            Mark as Finished
                        </Button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Delete Course Confirmation Modal -->
        <div
            v-if="showDeleteModal && courseToDelete"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4"
            @click.self="cancelDeleteCourse"
        >
            <div class="w-full max-w-md rounded-3xl border border-red-200/80 bg-white p-8 shadow-[0_24px_60px_rgba(220,38,38,0.45)]">
                <div class="flex flex-col items-center text-center space-y-4">
                    <!-- Icon -->
                    <div class="flex h-16 w-16 items-center justify-center rounded-full bg-red-100">
                        <AlertCircle class="h-8 w-8 text-red-600" />
                    </div>

                    <!-- Title -->
                    <div class="space-y-2">
                        <h3 class="text-2xl font-bold text-slate-900">
                            <span v-if="(courseToDelete.students_count || 0) > 0">Cannot Delete Course</span>
                            <span v-else>Delete Course?</span>
                        </h3>
                        <p class="text-sm text-slate-600 leading-relaxed">
                            <span v-if="(courseToDelete.students_count || 0) > 0">
                                Cannot delete <strong class="text-slate-900">{{ courseToDelete.title }}</strong>. 
                                There are <strong class="text-red-600">{{ courseToDelete.students_count }}</strong> student(s) enrolled in this course.
                            </span>
                            <span v-else>
                                Are you sure you want to delete <strong class="text-slate-900">{{ courseToDelete.title }}</strong>? 
                                This course will be archived.
                            </span>
                        </p>
                    </div>

                    <!-- Info Box -->
                    <div 
                        v-if="(courseToDelete.students_count || 0) > 0"
                        class="w-full rounded-xl border border-red-200 bg-red-50 p-4 text-left"
                    >
                        <div class="flex items-start gap-3">
                            <AlertCircle class="h-5 w-5 text-red-600 mt-0.5 shrink-0" />
                            <div class="space-y-1">
                                <p class="text-sm font-semibold text-red-900">
                                    Action Required
                                </p>
                                <p class="text-xs text-red-700 leading-relaxed">
                                    Please unenroll all students before deleting this course.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div 
                        v-else
                        class="w-full rounded-xl border border-amber-200 bg-amber-50 p-4 text-left"
                    >
                        <div class="flex items-start gap-3">
                            <AlertCircle class="h-5 w-5 text-amber-600 mt-0.5 shrink-0" />
                            <div class="space-y-1">
                                <p class="text-sm font-semibold text-amber-900">
                                    This action cannot be undone
                                </p>
                                <p class="text-xs text-amber-700 leading-relaxed">
                                    The course will be moved to the archive and removed from your active courses list.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex items-center gap-3 w-full pt-4">
                        <Button
                            type="button"
                            variant="outline"
                            class="flex-1 border-slate-300 text-slate-700 hover:bg-slate-50"
                            @click="cancelDeleteCourse"
                        >
                            <span v-if="(courseToDelete.students_count || 0) > 0">Close</span>
                            <span v-else>Cancel</span>
                        </Button>
                        <Button
                            v-if="(courseToDelete.students_count || 0) === 0"
                            type="button"
                            class="flex-1 bg-red-600 text-white hover:bg-red-700 font-semibold"
                            @click="confirmDeleteCourse"
                        >
                            <Trash2 class="h-4 w-4 mr-2" />
                            Delete Course
                        </Button>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

