<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Star, BookOpen, MessageSquare } from 'lucide-vue-next';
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

interface Rating {
    id: number;
    rating: number;
    comment: string | null;
    student_name: string;
    rated_at: string;
}

interface CourseRating {
    course_id: number;
    course_title: string;
    course_image: string | null;
    average_rating: number;
    total_ratings: number;
    ratings: Rating[];
}

interface Props {
    ratings: CourseRating[];
    overallAverage: number;
    totalRatings: number;
}

const props = defineProps<Props>();

const page = usePage();
const user = computed(() => page.props.auth?.user);
const userName = computed(() => user.value?.name || user.value?.first_name || 'Teacher');
const { getInitials: getInitialsFn } = useInitials();
const userInitials = computed(() => user.value ? getInitialsFn(user.value.name) : 'T');
</script>

<template>
    <AppLayout>
        <Head title="My Ratings" />

        <!-- Navbar -->
        <nav class="absolute top-0 left-0 right-0 z-50 border-b border-green-200 bg-white/80 backdrop-blur-sm">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-6">
                <div class="flex items-center gap-3">
                    <SidebarTrigger class="shrink-0 text-slate-700 hover:text-emerald-700 hover:bg-emerald-50" />
                    <Star class="h-5 w-5 text-green-700" />
                    <h2 class="text-lg font-semibold text-green-800">My Ratings</h2>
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
            <div class="mx-auto max-w-7xl px-6">
                <!-- Header -->
                <div class="mb-8">
                    <h1 class="text-3xl font-bold text-slate-900">My Ratings</h1>
                    <p class="mt-2 text-slate-600">View all ratings and feedback from students</p>
                </div>

                <!-- Overall Stats -->
                <div class="mb-8 grid gap-6 md:grid-cols-2">
                    <div class="rounded-2xl border border-green-200 bg-white p-6 shadow-sm">
                        <div class="flex items-center gap-4">
                            <div class="flex h-16 w-16 items-center justify-center rounded-full bg-yellow-100">
                                <Star class="h-8 w-8 text-yellow-600 fill-yellow-600" />
                            </div>
                            <div>
                                <p class="text-sm font-semibold text-slate-600">Overall Average Rating</p>
                                <p class="text-3xl font-bold text-slate-900">{{ props.overallAverage }}/5.0</p>
                            </div>
                        </div>
                    </div>
                    <div class="rounded-2xl border border-green-200 bg-white p-6 shadow-sm">
                        <div class="flex items-center gap-4">
                            <div class="flex h-16 w-16 items-center justify-center rounded-full bg-blue-100">
                                <MessageSquare class="h-8 w-8 text-blue-600" />
                            </div>
                            <div>
                                <p class="text-sm font-semibold text-slate-600">Total Ratings</p>
                                <p class="text-3xl font-bold text-slate-900">{{ props.totalRatings }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Ratings by Course -->
                <div v-if="props.ratings.length > 0" class="space-y-6">
                    <div
                        v-for="courseRating in props.ratings"
                        :key="courseRating.course_id"
                        class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm"
                    >
                        <!-- Course Header -->
                        <div class="mb-6 flex items-center gap-4 border-b border-slate-200 pb-4">
                            <div
                                v-if="courseRating.course_image"
                                class="h-16 w-16 shrink-0 rounded-lg overflow-hidden"
                            >
                                <img
                                    :src="courseRating.course_image"
                                    :alt="courseRating.course_title"
                                    class="h-full w-full object-cover"
                                />
                            </div>
                            <div
                                v-else
                                class="flex h-16 w-16 shrink-0 items-center justify-center rounded-lg bg-green-100"
                            >
                                <BookOpen class="h-8 w-8 text-green-600" />
                            </div>
                            <div class="flex-1 min-w-0">
                                <h3 class="text-xl font-bold text-slate-900 truncate">
                                    {{ courseRating.course_title }}
                                </h3>
                                <div class="mt-2 flex items-center gap-4">
                                    <div class="flex items-center gap-2">
                                        <Star class="h-5 w-5 text-yellow-400 fill-yellow-400" />
                                        <span class="text-sm font-semibold text-slate-700">
                                            {{ courseRating.average_rating }}/5.0
                                        </span>
                                    </div>
                                    <span class="text-sm text-slate-600">
                                        {{ courseRating.total_ratings }} rating{{ courseRating.total_ratings !== 1 ? 's' : '' }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Individual Ratings -->
                        <div class="space-y-4">
                            <div
                                v-for="rating in courseRating.ratings"
                                :key="rating.id"
                                class="rounded-lg border border-slate-100 bg-slate-50 p-4"
                            >
                                <div class="flex items-start gap-4">
                                    <Avatar class="h-10 w-10 shrink-0 border-2 border-slate-200">
                                        <AvatarFallback class="bg-blue-100 text-blue-700 text-sm font-semibold">
                                            {{ rating.student_name.charAt(0) }}
                                        </AvatarFallback>
                                    </Avatar>
                                    <div class="flex-1 min-w-0">
                                        <div class="mb-2 flex items-center gap-2">
                                            <span class="font-semibold text-slate-900">{{ rating.student_name }}</span>
                                            <div class="flex items-center gap-1">
                                                <Star
                                                    v-for="i in 5"
                                                    :key="i"
                                                    class="h-4 w-4 transition-colors"
                                                    :class="i <= rating.rating ? 'text-yellow-400 fill-yellow-400' : 'text-gray-300'"
                                                />
                                            </div>
                                            <span class="text-sm text-slate-600">{{ rating.rating }}/5</span>
                                        </div>
                                        <p v-if="rating.comment" class="text-sm text-slate-700 mb-2">
                                            {{ rating.comment }}
                                        </p>
                                        <p class="text-xs text-slate-500">
                                            {{ rating.rated_at }}
                                        </p>
                                    </div>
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
                        <div class="flex h-16 w-16 items-center justify-center rounded-full bg-yellow-100">
                            <Star class="h-8 w-8 text-yellow-600" />
                        </div>
                        <div class="space-y-2">
                            <h3 class="text-lg font-semibold text-gray-900">No ratings yet</h3>
                            <p class="text-sm text-gray-500">
                                Students haven't rated your courses yet. Ratings will appear here once students submit them.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

