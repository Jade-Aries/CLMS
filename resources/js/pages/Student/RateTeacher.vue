<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { GraduationCap, Star, BookOpen, Mail, X } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { SidebarTrigger } from '@/components/ui/sidebar';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import UserMenuContent from '@/components/UserMenuContent.vue';
import { Label } from '@/components/ui/label';
import InputError from '@/components/InputError.vue';
import { useInitials } from '@/composables/useInitials';

interface Course {
    id: number;
    title: string;
    image: string | null;
    rating: number | null;
    comment: string | null;
    has_rated: boolean;
}

interface Teacher {
    id: number;
    name: string;
    email: string;
    avatar?: string | null;
    courses: Course[];
    courses_count: number;
}

interface Props {
    teachers: Teacher[];
}

const props = defineProps<Props>();

const page = usePage();
const user = computed(() => page.props.auth?.user);
const userName = computed(() => user.value?.name || 'Student');
const { getInitials: getInitialsFn } = useInitials();
const userInitials = computed(() => user.value ? getInitialsFn(user.value.name) : 'S');

const selectedTeacher = ref<Teacher | null>(null);
const selectedCourse = ref<Course | null>(null);
const showRatingModal = ref(false);
const hoveredRating = ref<number | null>(null);

const ratingForm = useForm({
    teacher_id: null as number | null,
    course_id: null as number | null,
    rating: 0 as number,
    comment: '' as string,
});

function getInitials(name: string): string {
    return name
        .split(' ')
        .map((n) => n[0])
        .join('')
        .toUpperCase()
        .slice(0, 2);
}

function openRatingModal(teacher: Teacher, course: Course): void {
    selectedTeacher.value = teacher;
    selectedCourse.value = course;
    ratingForm.teacher_id = teacher.id;
    ratingForm.course_id = course.id;
    ratingForm.rating = course.rating || 0;
    ratingForm.comment = course.comment || '';
    showRatingModal.value = true;
}

function closeRatingModal(): void {
    showRatingModal.value = false;
    selectedTeacher.value = null;
    selectedCourse.value = null;
    ratingForm.clearErrors();
    ratingForm.reset();
    hoveredRating.value = null;
}

function setRating(rating: number): void {
    ratingForm.rating = rating;
}

function submitRating(): void {
    if (ratingForm.rating === 0) {
        return;
    }

    ratingForm.post('/student/rate-teacher', {
        onSuccess: () => {
            closeRatingModal();
            router.reload();
        },
    });
}

const displayRating = computed(() => {
    return hoveredRating.value || ratingForm.rating || 0;
});
</script>

<template>
    <AppLayout>
        <Head title="Rate Teacher" />

        <!-- Navbar -->
        <nav class="absolute top-0 left-0 right-0 z-50 border-b border-green-200 bg-white/80 backdrop-blur-sm">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-6">
                <div class="flex items-center gap-3">
                    <SidebarTrigger class="shrink-0 text-slate-700 hover:text-emerald-700 hover:bg-emerald-50" />
                    <Star class="h-5 w-5 text-green-700" />
                    <h2 class="text-lg font-semibold text-green-800">Rate Teacher</h2>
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
                <section class="flex flex-col gap-6 rounded-3xl border border-green-200 bg-white p-6 shadow-sm lg:flex-row lg:items-center lg:justify-between">
                    <div class="space-y-2">
                        <h1 class="text-3xl font-bold text-green-800">Welcome, {{ userName }}!</h1>
                        <p class="text-gray-600">Rate and review teachers from your enrolled courses to help improve the learning experience.</p>
                    </div>
                </section>

                <!-- Teachers Grid -->
                <div v-if="props.teachers.length > 0" class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    <div
                        v-for="teacher in props.teachers"
                        :key="teacher.id"
                        class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm hover:border-green-500 hover:shadow-lg hover:-translate-y-1 transition-all duration-300"
                    >
                        <!-- Teacher Header -->
                        <div class="mb-4 flex items-center gap-4">
                            <Avatar class="h-16 w-16 border-2 border-green-200">
                                <AvatarImage v-if="teacher?.avatar" :src="teacher.avatar" :alt="teacher.name" />
                                <AvatarFallback class="bg-green-100 text-green-700 text-lg font-semibold">
                                    {{ getInitials(teacher.name) }}
                                </AvatarFallback>
                            </Avatar>
                            <div class="flex-1 min-w-0">
                                <h3 class="text-lg font-bold text-slate-900 truncate">{{ teacher.name }}</h3>
                                <div class="mt-1 flex items-center gap-1 text-sm text-slate-500">
                                    <Mail class="h-4 w-4" />
                                    <span class="truncate">{{ teacher.email }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Courses Section -->
                        <div class="mb-4 space-y-2">
                            <div class="flex items-center gap-2 text-sm font-semibold text-slate-700">
                                <BookOpen class="h-4 w-4 text-green-600" />
                                <span>{{ teacher.courses_count }} Course{{ teacher.courses_count !== 1 ? 's' : '' }}</span>
                            </div>
                            <div class="space-y-2 max-h-64 overflow-y-auto">
                                <div
                                    v-for="course in teacher.courses"
                                    :key="course.id"
                                    class="flex items-center justify-between gap-2 rounded-lg border p-2 transition-all duration-300 hover:border-green-400 hover:shadow-sm"
                                    :class="course.has_rated ? 'border-green-200 bg-green-50' : 'border-slate-100 bg-slate-50'"
                                >
                                    <div class="flex items-center gap-2 flex-1 min-w-0">
                                        <div
                                            v-if="course.image"
                                            class="h-10 w-10 shrink-0 rounded-lg overflow-hidden"
                                        >
                                            <img
                                                :src="course.image"
                                                :alt="course.title"
                                                class="h-full w-full object-cover"
                                            />
                                        </div>
                                        <div
                                            v-else
                                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-green-100"
                                        >
                                            <BookOpen class="h-5 w-5 text-green-600" />
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <p class="truncate text-sm font-medium text-slate-900">
                                                {{ course.title }}
                                            </p>
                                            <div v-if="course.has_rated && course.rating" class="flex items-center gap-1 mt-1">
                                                <Star
                                                    v-for="i in 5"
                                                    :key="i"
                                                    class="h-3 w-3 transition-colors"
                                                    :class="i <= course.rating ? 'text-yellow-400 fill-yellow-400' : 'text-gray-300'"
                                                />
                                                <span class="text-xs text-slate-600 ml-1">{{ course.rating }}/5</span>
                                            </div>
                                        </div>
                                    </div>
                                    <Button
                                        v-if="!course.has_rated"
                                        variant="outline"
                                        size="sm"
                                        class="shrink-0 border-blue-500 text-blue-700 hover:bg-blue-50"
                                        @click="openRatingModal(teacher, course)"
                                    >
                                        <Star class="h-3.5 w-3.5 mr-1" />
                                        Rate
                                    </Button>
                                    <span
                                        v-else
                                        class="shrink-0 text-xs font-medium text-green-700 bg-green-100 px-2 py-1 rounded"
                                    >
                                        Rated
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Empty State -->
                <div
                    v-else
                    class="rounded-3xl border border-slate-200 bg-white p-12 text-center shadow-sm"
                >
                    <div class="flex flex-col items-center gap-4">
                        <div class="flex h-16 w-16 items-center justify-center rounded-full bg-blue-100">
                            <GraduationCap class="h-8 w-8 text-blue-600" />
                        </div>
                        <div class="space-y-2">
                            <h3 class="text-lg font-semibold text-gray-900">No teachers found</h3>
                            <p class="text-sm text-gray-500">
                                You need to enroll in courses to rate teachers
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Rating Modal -->
            <div
                v-if="showRatingModal && selectedTeacher"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/30 px-4"
                @click.self="closeRatingModal"
            >
                <div
                    class="w-full max-w-md rounded-3xl border border-blue-200/80 bg-white/95 p-8 shadow-[0_24px_60px_rgba(15,118,110,0.45)]"
                >
                    <header class="mb-6 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <Star class="h-6 w-6 text-yellow-500 fill-yellow-500" />
                            <div>
                                <h2 class="text-2xl font-semibold text-slate-900">
                                    Rate {{ selectedTeacher?.name }}
                                </h2>
                                <p v-if="selectedCourse" class="text-sm text-slate-600 mt-1">
                                    Course: {{ selectedCourse.title }}
                                </p>
                            </div>
                        </div>
                        <button
                            type="button"
                            @click="closeRatingModal"
                            class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                        >
                            <X class="h-5 w-5" />
                        </button>
                    </header>

                    <form @submit.prevent="submitRating" class="space-y-6">
                        <!-- Course Info (if already rated, show message) -->
                        <div v-if="selectedCourse?.has_rated" class="rounded-lg border border-yellow-200 bg-yellow-50 p-3">
                            <p class="text-sm text-yellow-800">
                                You have already rated this teacher for this course. You cannot rate again.
                            </p>
                        </div>
                        
                        <!-- Star Rating -->
                        <div class="space-y-2">
                            <Label class="text-sm font-semibold text-slate-700">
                                Rating <span class="text-red-500">*</span>
                            </Label>
                            <div class="flex items-center gap-2">
                                <button
                                    v-for="i in 5"
                                    :key="i"
                                    type="button"
                                    @click="setRating(i)"
                                    @mouseenter="hoveredRating = i"
                                    @mouseleave="hoveredRating = null"
                                    class="transition-transform hover:scale-110"
                                >
                                    <Star
                                        class="h-8 w-8 transition-colors"
                                        :class="i <= displayRating ? 'text-yellow-400 fill-yellow-400' : 'text-gray-300'"
                                    />
                                </button>
                                <span v-if="displayRating > 0" class="ml-2 text-sm font-semibold text-slate-700">
                                    {{ displayRating }}/5
                                </span>
                            </div>
                            <InputError :message="ratingForm.errors.rating" />
                        </div>

                        <!-- Comment -->
                        <div class="space-y-2">
                            <Label for="comment" class="text-sm font-semibold text-slate-700">
                                Comment (Optional)
                            </Label>
                            <textarea
                                id="comment"
                                v-model="ratingForm.comment"
                                rows="4"
                                placeholder="Share your thoughts about this teacher..."
                                class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                            />
                            <InputError :message="ratingForm.errors.comment" />
                        </div>

                        <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
                            <Button
                                type="button"
                                variant="outline"
                                @click="closeRatingModal"
                                class="border-slate-300 text-slate-700 hover:bg-slate-50"
                            >
                                Cancel
                            </Button>
                            <Button
                                type="submit"
                                :disabled="ratingForm.processing || ratingForm.rating === 0 || selectedCourse?.has_rated"
                                class="bg-blue-600 text-white hover:bg-blue-700"
                            >
                                <Star class="h-4 w-4 mr-2" />
                                {{ ratingForm.processing ? 'Submitting...' : 'Submit Rating' }}
                            </Button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

