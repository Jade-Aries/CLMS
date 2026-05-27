<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Form, Head, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import {
    BookOpen,
    Plus,
    Edit,
    Trash2,
    X,
    Filter,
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

interface Props {
    pendingCourses: Array<{
        id: number;
        title: string;
        description?: string;
        category?: string;
        status: string;
        image: string | null;
        students_count?: number;
        created_at?: string;
    }>;
}

const props = defineProps<Props>();

const page = usePage();
const user = computed(() => page.props.auth?.user);
const userName = computed(() => user.value?.name || user.value?.first_name || 'Teacher');
const { getInitials: getInitialsFn } = useInitials();
const userInitials = computed(() => user.value ? getInitialsFn(user.value.name) : 'T');

function getStatusColor(status: string): string {
    return status === 'pending' ? 'text-orange-600' : 'text-green-600';
}

function getStatusBg(status: string): string {
    return status === 'pending' ? 'bg-orange-50 border-orange-200' : 'bg-green-50 border-green-200';
}

const showCreateCourse = ref(false);
const selectedCategory = ref<string | null>(null);
const isCreateButtonClicked = ref(false);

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
        return props.pendingCourses;
    }
    return props.pendingCourses.filter((course) => course.category === selectedCategory.value);
});

const totalPendingCourses = computed(() => props.pendingCourses.length);
const showDeleteModal = ref(false);
const courseToDelete = ref<Props['pendingCourses'][0] | null>(null);

function deleteCourse(courseId: number): void {
    const course = props.pendingCourses.find((c) => c.id === courseId);
    
    if (!course) {
        return;
    }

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
            router.reload({ only: ['pendingCourses'] });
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
</script>

<template>
    <AppLayout>
        <Head title="ECOLEARN - Pending Courses" />

        <!-- Navbar -->
        <nav class="absolute top-0 left-0 right-0 z-50 border-b border-green-200 bg-white/80 backdrop-blur-sm">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-6">
                <div class="flex items-center gap-3">
                    <SidebarTrigger class="shrink-0 text-slate-700 hover:text-emerald-700 hover:bg-emerald-50" />
                    <h2 class="text-lg font-semibold text-green-800">Pending Courses</h2>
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
                        <h1 class="text-3xl font-bold text-green-800">Pending Courses</h1>
                        <p class="text-gray-600">Review and manage your pending course submissions.</p>
                    </div>
                </section>

                <!-- Stats Section -->
                <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    <!-- Total Pending Courses Card -->
                    <section class="rounded-2xl border border-green-200 bg-white p-6 shadow-sm transition-all duration-200 hover:border-green-500 hover:-translate-y-1 hover:shadow-md">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Total Pending Courses</p>
                                <p class="text-3xl font-bold text-green-800 mt-2">{{ totalPendingCourses }}</p>
                            </div>
                            <div class="flex h-12 w-12 items-center justify-center rounded-full bg-orange-100">
                                <BookOpen class="h-6 w-6 text-orange-600" />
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

                <!-- Pending Courses Grid -->
                <section v-if="filteredCourses.length > 0" class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    <article
                        v-for="course in filteredCourses"
                        :key="course.id"
                        class="rounded-2xl border border-gray-200 bg-white overflow-hidden shadow-sm hover:border-green-500 hover:shadow-lg transition-all duration-200 hover:-translate-y-1"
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
                            <p
                                v-if="course.created_at"
                                class="text-xs text-gray-400"
                            >
                                Created {{ course.created_at }}
                            </p>

                            <div class="flex items-center gap-2 pt-2 border-t border-gray-100">
                                <Button
                                    variant="outline"
                                    size="sm"
                                    class="flex-1 border-green-600 text-green-700 hover:bg-green-50"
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
                    v-else-if="props.pendingCourses.length === 0"
                    class="rounded-3xl border border-gray-200 bg-white p-12 shadow-sm text-center"
                >
                    <div class="flex flex-col items-center gap-4">
                        <div class="flex h-16 w-16 items-center justify-center rounded-full bg-green-100">
                            <BookOpen class="h-8 w-8 text-green-600" />
                        </div>
                        <div class="space-y-2">
                            <h3 class="text-lg font-semibold text-gray-900">No pending courses</h3>
                            <p class="text-sm text-gray-500">
                                All your courses have been approved or you haven't created any courses yet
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
                                No pending courses match the selected category filter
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

