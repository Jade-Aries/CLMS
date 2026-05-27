<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Clock, BookOpen, User, Search, ArrowUpDown } from 'lucide-vue-next';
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

interface PendingEnrollment {
    id: number;
    course_id: number;
    course_title: string;
    course_description?: string;
    course_category?: string;
    course_image: string | null;
    teacher?: {
        id: number;
        name: string;
        email: string;
        avatar?: string | null;
    };
    lessons_count?: number;
    requested_at?: string;
}

interface Props {
    pendingEnrollments: PendingEnrollment[];
}

const props = defineProps<Props>();

const page = usePage();
const user = computed(() => page.props.auth?.user);
const userName = computed(() => user.value?.name || 'Student');
const { getInitials: getInitialsFn } = useInitials();
const userInitials = computed(() => user.value ? getInitialsFn(user.value.name) : 'S');

const searchQuery = ref('');
const sortBy = ref('all');

const filteredAndSortedEnrollments = computed(() => {
    let enrollments = [...props.pendingEnrollments];
    
    // Apply search filter
    if (searchQuery.value.trim()) {
        const query = searchQuery.value.toLowerCase();
        enrollments = enrollments.filter(
            (enrollment) =>
                enrollment.course_title.toLowerCase().includes(query) ||
                enrollment.course_description?.toLowerCase().includes(query) ||
                enrollment.course_category?.toLowerCase().includes(query) ||
                enrollment.teacher?.name.toLowerCase().includes(query),
        );
    }
    
    // Apply category filtering
    if (sortBy.value !== 'all' && sortBy.value.startsWith('category-')) {
        const selectedCategory = sortBy.value.replace('category-', '');
        enrollments = enrollments.filter((enrollment) => enrollment.course_category === selectedCategory);
    }
    
    return enrollments;
});

function getInitials(name: string): string {
    return getInitialsFn(name);
}
</script>

<template>
    <AppLayout>
        <Head title="Pending Courses" />

        <!-- Navbar -->
        <nav class="absolute top-0 left-0 right-0 z-50 border-b border-green-200 bg-white/80 backdrop-blur-sm">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-6">
                <div class="flex items-center gap-3">
                    <SidebarTrigger class="shrink-0 text-slate-700 hover:text-emerald-700 hover:bg-emerald-50" />
                    <Clock class="h-5 w-5 text-green-700" />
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
                <!-- Welcome Card -->
                <section class="flex flex-col gap-6 rounded-3xl border border-green-200 bg-white p-6 shadow-sm lg:flex-row lg:items-center lg:justify-between">
                    <div class="space-y-2">
                        <h1 class="text-3xl font-bold text-green-800">Welcome, {{ userName }}!</h1>
                        <p class="text-gray-600">Review your pending course enrollments waiting for teacher approval.</p>
                    </div>
                </section>

            <!-- Search and Sort Bar -->
            <div class="mb-6 flex flex-col sm:flex-row gap-4">
                <div class="relative flex-1 max-w-md">
                    <Search class="absolute left-3 top-1/2 transform -translate-y-1/2 h-5 w-5 text-slate-400" />
                    <Input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Search pending courses..."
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

            <!-- Pending Enrollments -->
            <div v-if="filteredAndSortedEnrollments.length > 0" class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                <div
                    v-for="enrollment in filteredAndSortedEnrollments"
                    :key="enrollment.id"
                    class="rounded-xl border border-orange-200 bg-white overflow-hidden hover:shadow-lg transition-shadow"
                >
                    <img
                        v-if="enrollment.course_image"
                        :src="enrollment.course_image"
                        :alt="enrollment.course_title"
                        class="w-full h-48 object-cover"
                    />
                    <div class="p-5">
                        <div class="flex items-center gap-2 mb-2">
                            <span v-if="enrollment.course_category" class="text-xs font-medium text-emerald-600 bg-emerald-50 px-2 py-1 rounded">
                                {{ enrollment.course_category }}
                            </span>
                            <span class="text-xs font-medium text-orange-600 bg-orange-50 px-2 py-1 rounded">
                                Pending
                            </span>
                        </div>
                        <h3 class="text-lg font-bold text-slate-900 mb-2 line-clamp-2">{{ enrollment.course_title }}</h3>
                        <p v-if="enrollment.course_description" class="text-sm text-slate-600 line-clamp-3 mb-4">
                            {{ enrollment.course_description }}
                        </p>
                        <div class="flex items-center gap-4 text-xs text-slate-500 pt-2 border-t border-gray-100 mb-4">
                            <span class="flex items-center gap-1">
                                <BookOpen class="h-3.5 w-3.5" />
                                {{ enrollment.lessons_count || 0 }} lessons
                            </span>
                        </div>
                        <div v-if="enrollment.teacher" class="flex items-center gap-2 mb-4 pt-3 border-t border-gray-100">
                            <Avatar class="h-6 w-6">
                                <AvatarImage v-if="enrollment.teacher?.avatar" :src="enrollment.teacher.avatar" :alt="enrollment.teacher.name" />
                                <AvatarFallback class="text-xs bg-emerald-100 text-emerald-700">
                                    {{ getInitials(enrollment.teacher.name) }}
                                </AvatarFallback>
                            </Avatar>
                            <span class="text-xs text-slate-600">{{ enrollment.teacher.name }}</span>
                        </div>
                        <div class="rounded-lg border border-orange-200 bg-orange-50 p-3">
                            <div class="flex items-center gap-2 text-sm text-orange-700">
                                <Clock class="h-4 w-4" />
                                <span>Requested {{ enrollment.requested_at }}</span>
                            </div>
                            <p class="text-xs text-orange-600 mt-1">Waiting for teacher approval</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Empty State -->
            <div v-else class="text-center py-12 rounded-xl border border-gray-200 bg-white">
                <Clock class="h-12 w-12 text-slate-400 mx-auto mb-4" />
                <p class="text-lg font-semibold text-slate-900 mb-2">No pending enrollments</p>
                <p class="text-slate-600">All your enrollment requests have been processed.</p>
            </div>
            </div>
        </div>
    </AppLayout>
</template>


