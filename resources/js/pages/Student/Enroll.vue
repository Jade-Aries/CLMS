<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import {
    BookOpen,
    Plus,
    Search,
    User,
    ArrowUpDown,
} from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { SidebarTrigger } from '@/components/ui/sidebar';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import UserMenuContent from '@/components/UserMenuContent.vue';
import { useInitials } from '@/composables/useInitials';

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
        avatar?: string | null;
    };
    lessons_count?: number;
    students_count?: number;
    max_students?: number;
    is_full?: boolean;
    created_at?: string;
}

interface Props {
    availableCourses: Course[];
}

const props = defineProps<Props>();

const page = usePage();
const user = computed(() => page.props.auth?.user);
const userName = computed(() => user.value?.name || 'Student');
const { getInitials: getInitialsFn } = useInitials();
const userInitials = computed(() => user.value ? getInitialsFn(user.value.name) : 'S');

const searchQuery = ref('');
const sortBy = ref('all');
const enrollmentForm = useForm({
    course_id: null as number | null,
});

const filteredAndSortedCourses = computed(() => {
    let courses = [...props.availableCourses];
    
    // Apply search filter
    if (searchQuery.value.trim()) {
        const query = searchQuery.value.toLowerCase();
        courses = courses.filter(
            (course) =>
                course.title.toLowerCase().includes(query) ||
                course.description?.toLowerCase().includes(query) ||
                course.category?.toLowerCase().includes(query) ||
                course.teacher?.name.toLowerCase().includes(query),
        );
    }
    
    // Apply category filtering
    if (sortBy.value !== 'all' && sortBy.value.startsWith('category-')) {
        const selectedCategory = sortBy.value.replace('category-', '');
        courses = courses.filter((course) => course.category === selectedCategory);
    }
    
    return courses;
});

function getInitials(name: string): string {
    return getInitialsFn(name);
}

function enrollInCourse(courseId: number): void {
    enrollmentForm.course_id = courseId;
    enrollmentForm.post('/student/enrollments', {
        onSuccess: () => {
            enrollmentForm.reset();
            router.visit('/student/dashboard');
        },
    });
}
</script>

<template>
    <AppLayout>
        <Head title="Enroll in Courses" />

        <!-- Navbar -->
        <nav class="absolute top-0 left-0 right-0 z-50 border-b border-green-200 bg-white/80 backdrop-blur-sm">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-6">
                <div class="flex items-center gap-3">
                    <SidebarTrigger class="shrink-0 text-slate-700 hover:text-emerald-700 hover:bg-emerald-50" />
                    <Plus class="h-5 w-5 text-green-700" />
                    <h2 class="text-lg font-semibold text-green-800">Enroll in Courses</h2>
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
                        <p class="text-gray-600">Browse and enroll in courses to start your learning journey.</p>
                    </div>
                </section>

            <!-- Search and Sort Bar -->
            <div class="mb-6 flex flex-col sm:flex-row gap-4">
                <div class="relative flex-1 max-w-md">
                    <Search class="absolute left-3 top-1/2 transform -translate-y-1/2 h-5 w-5 text-slate-400" />
                    <Input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Search courses..."
                        class="pl-10"
                    />
                </div>
                <div class="flex items-center gap-2">
                    <ArrowUpDown class="h-5 w-5 text-slate-400" />
                    <select
                        v-model="sortBy"
                        class="flex h-10 rounded-md border border-gray-300 bg-white px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-green-500 focus-visible:ring-offset-2"
                    >
                        <option value="all">All Categories</option>
                        <option value="category-Climate Science">Category: Climate Science</option>
                        <option value="category-Renewable Energy">Category: Renewable Energy</option>
                        <option value="category-Sustainability">Category: Sustainability</option>
                        <option value="category-Climate Policy">Category: Climate Policy</option>
                        <option value="category-Green Technology">Category: Green Technology</option>
                    </select>
                </div>
            </div>

            <!-- Courses Grid -->
            <div v-if="filteredAndSortedCourses.length > 0" class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                <div
                    v-for="course in filteredAndSortedCourses"
                    :key="course.id"
                    class="rounded-xl border border-gray-200 bg-white overflow-hidden hover:shadow-lg hover:border-green-500 hover:-translate-y-1 transition-all duration-300"
                >
                    <img
                        v-if="course.image"
                        :src="course.image"
                        :alt="course.title"
                        class="w-full h-48 object-cover"
                    />
                    <div class="p-5">
                        <div class="flex items-center gap-2 mb-2">
                            <span v-if="course.category" class="text-xs font-medium text-emerald-600 bg-emerald-50 px-2 py-1 rounded">
                                {{ course.category }}
                            </span>
                        </div>
                        <h3 class="text-lg font-bold text-slate-900 mb-2 line-clamp-2">{{ course.title }}</h3>
                        <p v-if="course.description" class="text-sm text-slate-600 line-clamp-3 mb-4">
                            {{ course.description }}
                        </p>
                        <div class="flex items-center gap-4 text-xs text-slate-500 pt-2 border-t border-gray-100 mb-4">
                            <span class="flex items-center gap-1">
                                <BookOpen class="h-3.5 w-3.5" />
                                {{ course.lessons_count || 0 }} lessons
                            </span>
                            <span class="flex items-center gap-1">
                                <User class="h-3.5 w-3.5" />
                                {{ course.students_count || 0 }}/{{ course.max_students || 30 }} students
                            </span>
                        </div>
                        <div v-if="course.is_full" class="mb-4">
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700 border border-red-200">
                                Course Full
                            </span>
                        </div>
                        <div v-if="course.teacher" class="flex items-center gap-2 mb-4 pt-3 border-t border-gray-100">
                            <Avatar class="h-6 w-6">
                                <AvatarImage v-if="course.teacher?.avatar" :src="course.teacher.avatar" :alt="course.teacher.name" />
                                <AvatarFallback class="text-xs bg-emerald-100 text-emerald-700">
                                    {{ getInitials(course.teacher.name) }}
                                </AvatarFallback>
                            </Avatar>
                            <span class="text-xs text-slate-600">{{ course.teacher.name }}</span>
                        </div>
                        <Button
                            class="w-full bg-green-600 text-white hover:bg-green-700 disabled:bg-gray-400 disabled:cursor-not-allowed"
                            :disabled="enrollmentForm.processing || course.is_full"
                            @click="enrollInCourse(course.id)"
                        >
                            <Plus class="h-4 w-4 mr-2" />
                            {{ course.is_full ? 'Course Full' : enrollmentForm.processing ? 'Requesting...' : 'Enroll Now' }}
                        </Button>
                    </div>
                </div>
            </div>

            <!-- Empty State -->
            <div v-else class="text-center py-12">
                <BookOpen class="h-12 w-12 text-slate-400 mx-auto mb-4" />
                <p class="text-lg font-semibold text-slate-900 mb-2">No courses available</p>
                <p class="text-slate-600">There are no courses available for enrollment at this time.</p>
            </div>
            </div>
        </div>
    </AppLayout>
</template>

