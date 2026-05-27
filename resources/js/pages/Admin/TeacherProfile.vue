<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { Mail, User, GraduationCap, Star, BookOpen, MessageSquare, ArrowLeft } from 'lucide-vue-next';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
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
    teacher: {
        id: number;
        name: string;
        email: string;
        role: string;
        status: string;
        first_name: string | null;
        last_name: string | null;
        username: string | null;
        avatar?: string | null;
        created_at: string | null;
    };
    ratings: CourseRating[];
    overallAverage: number;
    totalRatings: number;
}

const props = defineProps<Props>();
const { getInitials } = useInitials();
</script>

<template>
    <AppLayout>
        <Head title="Teacher Profile" />

        <div
            class="min-h-[calc(100vh-4rem)] bg-gradient-to-b from-emerald-50 via-white to-emerald-50 py-10"
        >
            <div class="mx-auto max-w-3xl px-6">
                <!-- Back Button -->
                <div class="mb-4">
                    <Button
                        type="button"
                        variant="outline"
                        class="border-emerald-200 text-emerald-700 hover:bg-emerald-50"
                        @click="router.visit('/admin/teachers')"
                    >
                        <ArrowLeft class="h-4 w-4 mr-2" />
                        Back to Teachers
                    </Button>
                </div>

                <section
                    class="rounded-3xl border border-emerald-200/70 bg-white/95 p-8 shadow-[0_20px_45px_rgba(16,185,129,0.15)]"
                >
                    <header class="mb-6 flex flex-col gap-4">
                        <p
                            class="text-xs font-semibold uppercase tracking-[0.35em] text-emerald-700"
                        >
                            Teacher Profile
                        </p>
                        <div class="flex items-center gap-4">
                            <Avatar class="h-20 w-20 border-2 border-emerald-200">
                                <AvatarImage v-if="props.teacher?.avatar" :src="props.teacher.avatar" :alt="props.teacher.name" />
                                <AvatarFallback class="bg-emerald-100 text-emerald-700 text-xl font-semibold">
                                    {{ getInitials(props.teacher.name) }}
                                </AvatarFallback>
                            </Avatar>
                            <div>
                                <h1 class="text-2xl font-semibold text-slate-900">
                                    {{ props.teacher.name }}
                                </h1>
                                <p class="text-sm text-slate-500">
                                    Teacher account created successfully.
                                </p>
                            </div>
                        </div>
                    </header>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="space-y-1">
                            <p class="text-xs font-semibold uppercase text-slate-400">
                                Full name
                            </p>
                            <p class="flex items-center gap-2 text-sm text-slate-900">
                                <User class="h-4 w-4 text-emerald-600" />
                                {{ props.teacher.first_name }} {{ props.teacher.last_name }}
                            </p>
                        </div>

                        <div class="space-y-1">
                            <p class="text-xs font-semibold uppercase text-slate-400">
                                Username
                            </p>
                            <p class="text-sm text-slate-900">
                                {{ props.teacher.username }}
                            </p>
                        </div>

                        <div class="space-y-1">
                            <p class="text-xs font-semibold uppercase text-slate-400">
                                Email
                            </p>
                            <p class="flex items-center gap-2 text-sm text-slate-900">
                                <Mail class="h-4 w-4 text-emerald-600" />
                                {{ props.teacher.email }}
                            </p>
                        </div>

                        <div class="space-y-1">
                            <p class="text-xs font-semibold uppercase text-slate-400">
                                Role
                            </p>
                            <p class="flex items-center gap-2 text-sm text-slate-900">
                                <GraduationCap class="h-4 w-4 text-emerald-600" />
                                {{ props.teacher.role }}
                            </p>
                        </div>

                        <div class="space-y-1">
                            <p class="text-xs font-semibold uppercase text-slate-400">
                                Status
                            </p>
                            <p class="text-sm text-emerald-700 font-semibold">
                                {{ props.teacher.status }}
                            </p>
                        </div>
                        <div class="space-y-1" v-if="props.teacher.created_at">
                            <p class="text-xs font-semibold uppercase text-slate-400">
                                Created at
                            </p>
                            <p class="text-sm text-slate-900">
                                {{ props.teacher.created_at }}
                            </p>
                        </div>
                    </div>

                    <!-- Ratings Section -->
                    <div class="mt-8 border-t border-emerald-200 pt-8">
                        <h2 class="mb-6 text-xl font-semibold text-slate-900">Ratings & Reviews</h2>

                        <!-- Overall Stats -->
                        <div class="mb-6 grid gap-4 md:grid-cols-2">
                            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-12 w-12 items-center justify-center rounded-full bg-yellow-100">
                                        <Star class="h-6 w-6 text-yellow-600 fill-yellow-600" />
                                    </div>
                                    <div>
                                        <p class="text-xs font-semibold text-slate-600">Overall Average</p>
                                        <p class="text-2xl font-bold text-slate-900">{{ props.overallAverage }}/5.0</p>
                                    </div>
                                </div>
                            </div>
                            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-12 w-12 items-center justify-center rounded-full bg-blue-100">
                                        <MessageSquare class="h-6 w-6 text-blue-600" />
                                    </div>
                                    <div>
                                        <p class="text-xs font-semibold text-slate-600">Total Ratings</p>
                                        <p class="text-2xl font-bold text-slate-900">{{ props.totalRatings }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Ratings by Course -->
                        <div v-if="props.ratings.length > 0" class="space-y-4">
                            <div
                                v-for="courseRating in props.ratings"
                                :key="courseRating.course_id"
                                class="rounded-xl border border-slate-200 bg-white p-4"
                            >
                                <!-- Course Header -->
                                <div class="mb-4 flex items-center gap-3 border-b border-slate-200 pb-3">
                                    <div
                                        v-if="courseRating.course_image"
                                        class="h-12 w-12 shrink-0 rounded-lg overflow-hidden"
                                    >
                                        <img
                                            :src="courseRating.course_image"
                                            :alt="courseRating.course_title"
                                            class="h-full w-full object-cover"
                                        />
                                    </div>
                                    <div
                                        v-else
                                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-emerald-100"
                                    >
                                        <BookOpen class="h-6 w-6 text-emerald-600" />
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <h3 class="text-lg font-bold text-slate-900 truncate">
                                            {{ courseRating.course_title }}
                                        </h3>
                                        <div class="mt-1 flex items-center gap-3">
                                            <div class="flex items-center gap-1">
                                                <Star class="h-4 w-4 text-yellow-400 fill-yellow-400" />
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
                                <div class="space-y-3">
                                    <div
                                        v-for="rating in courseRating.ratings"
                                        :key="rating.id"
                                        class="rounded-lg border border-slate-100 bg-slate-50 p-3"
                                    >
                                        <div class="flex items-start gap-3">
                                            <Avatar class="h-8 w-8 shrink-0 border-2 border-slate-200">
                                                <AvatarFallback class="bg-blue-100 text-blue-700 text-xs font-semibold">
                                                    {{ rating.student_name.charAt(0) }}
                                                </AvatarFallback>
                                            </Avatar>
                                            <div class="flex-1 min-w-0">
                                                <div class="mb-1 flex items-center gap-2">
                                                    <span class="text-sm font-semibold text-slate-900">{{ rating.student_name }}</span>
                                                    <div class="flex items-center gap-1">
                                                        <Star
                                                            v-for="i in 5"
                                                            :key="i"
                                                            class="h-3 w-3 transition-colors"
                                                            :class="i <= rating.rating ? 'text-yellow-400 fill-yellow-400' : 'text-gray-300'"
                                                        />
                                                    </div>
                                                    <span class="text-xs text-slate-600">{{ rating.rating }}/5</span>
                                                </div>
                                                <p v-if="rating.comment" class="text-xs text-slate-700 mb-1">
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
                            class="rounded-xl border border-slate-200 bg-slate-50 p-8 text-center"
                        >
                            <div class="flex flex-col items-center gap-3">
                                <div class="flex h-12 w-12 items-center justify-center rounded-full bg-yellow-100">
                                    <Star class="h-6 w-6 text-yellow-600" />
                                </div>
                                <div class="space-y-1">
                                    <h3 class="text-sm font-semibold text-gray-900">No ratings yet</h3>
                                    <p class="text-xs text-gray-500">
                                        This teacher hasn't received any ratings yet.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </AppLayout>
</template>


