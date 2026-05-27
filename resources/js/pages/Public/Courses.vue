<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { BookOpen, Users, Search, Sprout } from 'lucide-vue-next';
import { login, register } from '@/routes';
import AppLogo from '@/components/AppLogo.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { useInitials } from '@/composables/useInitials';

const { getInitials } = useInitials();

interface CourseCard {
    id: number;
    title: string;
    description: string | null;
    category: string | null;
    image: string | null;
    lessons_count: number;
    students_count: number;
    status: string;
    created_at: string | null;
    teacher: {
        name: string | null;
        email: string | null;
        avatar?: string | null;
    };
}

interface Props {
    courses: CourseCard[];
}

const props = defineProps<Props>();

const searchQuery = ref('');
const selectedCategory = ref<'all' | 'Climate Science' | 'Renewable Energy' | 'Sustainability' | 'Climate Policy' | 'Green Technology'>('all');
const categories: Array<typeof selectedCategory.value> = [
    'Climate Science',
    'Renewable Energy',
    'Sustainability',
    'Climate Policy',
    'Green Technology',
];

const expandedCourseId = ref<number | null>(null);
const expandedCourse = computed(() => props.courses.find((c) => c.id === expandedCourseId.value) || null);

const toggleDetails = (courseId: number): void => {
    expandedCourseId.value = expandedCourseId.value === courseId ? null : courseId;
};

const filteredCourses = computed(() => {
    let list = [...props.courses];

    if (searchQuery.value.trim()) {
        const q = searchQuery.value.toLowerCase();
        list = list.filter((course) =>
            [course.title, course.description, course.category, course.teacher.name]
                .filter(Boolean)
                .some((field) => field?.toLowerCase().includes(q)),
        );
    }

    if (selectedCategory.value !== 'all') {
        list = list.filter((course) => course.category === selectedCategory.value);
    }

    return list;
});
</script>

<template>
    <div class="bg-[#e6faef] min-h-screen flex flex-col">
        <Head title="Browse Courses" />

        <!-- Public nav -->
        <header class="w-full border-b border-white bg-white backdrop-blur-sm text-emerald-900">
            <nav class="mx-auto flex max-w-7xl items-center justify-between px-6 py-4 lg:px-12 lg:py-5">
                <Link href="/">
                    <AppLogo />
                </Link>
                <div class="flex items-center gap-3">
                    <Link
                        :href="login().url"
                        class="rounded-full border border-[#00af3c] bg-[#00af3c] px-5 py-2 text-sm font-semibold text-white transition duration-200 ease-out hover:border-[#009630] hover:bg-[#009630] hover:scale-105"
                    >
                        Login
                    </Link>
                    <Link
                        :href="register().url"
                        class="rounded-full border border-[#00af3c] bg-[#00af3c] px-5 py-2 text-sm font-semibold text-white transition duration-200 ease-out hover:border-[#009630] hover:bg-[#009630] hover:scale-105"
                    >
                        Sign up
                    </Link>
                </div>
            </nav>
        </header>

        <!-- Hero -->
        <section class="bg-green-50 px-6 py-12 lg:px-12 lg:py-16">
            <div class="mx-auto max-w-5xl text-center space-y-4">
                <p class="text-sm font-semibold text-green-700 uppercase tracking-wide">
                    Courses
                </p>
                <h1 class="text-3xl font-bold text-green-800 lg:text-4xl">
                    Explore our climate and sustainability courses
                </h1>
                <p class="text-lg text-slate-600">
                    Guests can browse freely. To enroll, create your free account and start learning.
                </p>
            </div>
        </section>

        <!-- Filters -->
        <section class="px-6 py-6 lg:px-12">
            <div class="mx-auto flex max-w-6xl flex-col gap-4 md:flex-row md:items-center md:justify-between">
                <div class="relative w-full md:max-w-md">
                    <Search class="absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" />
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Search courses..."
                        class="w-full rounded-lg border border-green-300 bg-white px-10 py-2 text-sm transition duration-200 hover:border-green-500 focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-500/20"
                    />
                </div>
                <div class="flex items-center gap-2">
                    <select
                        v-model="selectedCategory"
                        class="h-10 rounded-md border border-green-300 bg-white px-3 py-2 text-sm transition duration-200 hover:border-green-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-green-500 focus-visible:ring-offset-2"
                    >
                        <option value="all">All categories</option>
                        <option v-for="cat in categories" :key="cat" :value="cat">
                            {{ cat }}
                        </option>
                    </select>
                </div>
            </div>
        </section>

        <!-- Courses -->
        <section class="px-6 pb-12 lg:px-12 lg:pb-16">
            <div v-if="filteredCourses.length === 0" class="mx-auto max-w-4xl rounded-xl border border-slate-200 bg-slate-50 p-8 text-center">
                <p class="text-lg font-semibold text-slate-800">No courses match your search.</p>
                <p class="text-slate-600 mt-2">Try adjusting the search or sort options.</p>
            </div>

            <div v-else class="mx-auto grid max-w-6xl gap-6 md:grid-cols-2 lg:grid-cols-3">
                <article
                    v-for="course in filteredCourses"
                    :key="course.id"
                    class="relative flex h-full flex-col overflow-hidden rounded-xl border border-green-300 bg-white shadow-sm transition hover:-translate-y-1 hover:shadow-md hover:border-green-400"
                >
                    <div
                        v-if="course.image"
                        class="h-40 w-full bg-cover bg-center"
                        :style="`background-image: url(${course.image})`"
                    ></div>
                    <div v-else class="h-40 w-full bg-gradient-to-br from-green-50 to-slate-50 flex items-center justify-center text-sm text-slate-500">
                        No course image
                    </div>

                    <div class="flex flex-1 flex-col gap-3 p-4">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-semibold text-emerald-700 bg-emerald-50 px-2 py-1 rounded">
                                {{ course.category || 'General' }}
                            </span>
                        </div>

                        <h3 class="text-lg font-bold text-slate-900 line-clamp-2">
                            {{ course.title }}
                        </h3>
                        <p class="text-sm text-slate-600 line-clamp-3">
                            {{ course.description || 'Learn essential climate and sustainability topics.' }}
                        </p>

                        <div class="mt-auto space-y-2 text-sm text-slate-600">
                            <div class="flex items-center gap-2">
                                <BookOpen class="h-4 w-4 text-green-600" />
                                <span>{{ course.lessons_count }} lessons</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <Users class="h-4 w-4 text-green-600" />
                                <div class="flex items-center gap-2">
                                    <Avatar class="h-5 w-5">
                                        <AvatarImage v-if="course.teacher?.avatar" :src="course.teacher.avatar" :alt="course.teacher.name || 'Teacher'" />
                                        <AvatarFallback class="text-xs bg-emerald-100 text-emerald-700">
                                            {{ course.teacher.name ? getInitials(course.teacher.name) : 'T' }}
                                        </AvatarFallback>
                                    </Avatar>
                                    <span>{{ course.teacher.name || 'Teacher' }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex flex-col gap-2">
                            <button
                                type="button"
                                class="inline-flex items-center justify-center gap-2 rounded-lg border border-green-600 bg-green-600 px-4 py-2 text-sm font-semibold text-white transition duration-200 ease-out hover:border-green-700 hover:bg-green-700 hover:-translate-y-0.5"
                                @click="toggleDetails(course.id)"
                            >
                                View details
                            </button>
                            <Link
                                :href="register().url"
                                class="inline-flex items-center justify-center gap-2 rounded-lg border border-green-600 bg-green-600 px-4 py-2 text-sm font-semibold text-white transition duration-200 ease-out hover:border-green-700 hover:bg-green-700 hover:-translate-y-0.5"
                            >
                                Enroll now – free sign up
                            </Link>
                        </div>
                    </div>
                </article>
            </div>
        </section>
        <transition name="fade">
            <div
                v-if="expandedCourse && expandedCourseId"
                class="fixed inset-0 z-50 flex items-start justify-center bg-black/60 backdrop-blur-sm px-4 py-10 overflow-auto"
            >
                <div class="relative w-full max-w-4xl rounded-2xl bg-white shadow-2xl border border-emerald-200 p-6 lg:p-8">
                    <button
                        type="button"
                        class="absolute right-4 top-4 text-emerald-700 hover:text-emerald-900 transition"
                        @click="toggleDetails(expandedCourse.id)"
                    >
                        ✕
                    </button>
                    <div class="grid gap-6 lg:grid-cols-2">
                        <div class="space-y-3">
                            <p class="text-sm font-semibold uppercase tracking-wide text-emerald-600">Course</p>
                            <h2 class="text-2xl font-bold text-emerald-900">{{ expandedCourse.title }}</h2>
                            <p class="text-emerald-800">
                                {{ expandedCourse.description || 'Explore climate and sustainability topics tailored for learners.' }}
                            </p>
                            <div class="flex flex-wrap gap-3 text-sm text-emerald-800">
                                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-3 py-1 border border-emerald-200">
                                    Lessons: {{ expandedCourse.lessons_count }}
                                </span>
                                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-3 py-1 border border-emerald-200">
                                    Students enrolled: {{ expandedCourse.students_count }}
                                </span>
                                <span class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1 border border-emerald-200">
                                    <Avatar class="h-5 w-5">
                                        <AvatarImage v-if="expandedCourse.teacher?.avatar" :src="expandedCourse.teacher.avatar" :alt="expandedCourse.teacher.name || 'Teacher'" />
                                        <AvatarFallback class="text-xs bg-emerald-100 text-emerald-700">
                                            {{ expandedCourse.teacher.name ? getInitials(expandedCourse.teacher.name) : 'T' }}
                                        </AvatarFallback>
                                    </Avatar>
                                    Teacher: {{ expandedCourse.teacher.name || 'Teacher' }}
                                </span>
                            </div>
                            <div class="flex flex-col sm:flex-row gap-3 pt-4">
                                <Link
                                    :href="login().url"
                                    class="inline-flex items-center justify-center gap-2 rounded-full border border-[#00af3c] bg-[#00af3c] px-5 py-2 text-sm font-semibold text-white transition duration-200 ease-out hover:border-[#009630] hover:bg-[#009630] hover:scale-105"
                                >
                                    Login to enroll
                                </Link>
                                <Link
                                    :href="register().url"
                                    class="inline-flex items-center justify-center gap-2 rounded-full border border-[#00af3c] bg-[#00af3c] px-5 py-2 text-sm font-semibold text-white transition duration-200 ease-out hover:border-[#009630] hover:bg-[#009630] hover:scale-105"
                                >
                                    Sign up free
                                </Link>
                            </div>
                        </div>
                        <div class="rounded-xl border border-emerald-100 bg-emerald-50/60 p-4 flex flex-col gap-3">
                            <h3 class="text-lg font-semibold text-emerald-900">At a glance</h3>
                            <div class="space-y-2 text-emerald-800 text-sm">
                                <p><span class="font-semibold">Category:</span> {{ expandedCourse.category || 'General' }}</p>
                                <p><span class="font-semibold">Status:</span> {{ expandedCourse.status }}</p>
                                <p><span class="font-semibold">Created:</span> {{ expandedCourse.created_at || '—' }}</p>
                                <p><span class="font-semibold">Teacher email:</span> {{ expandedCourse.teacher.email || '—' }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </transition>
        <footer class="mt-auto bg-[#00af3c] text-white">
            <div class="mx-auto max-w-7xl px-6 py-12 lg:px-12 grid gap-10 lg:grid-cols-4">
                <div class="space-y-3">
                    <Link
                        href="/"
                        class="inline-flex items-center gap-3 rounded-xl bg-white px-4 py-3 text-[#00af3c] shadow-md shadow-emerald-500/20 transition duration-200 ease-out hover:-translate-y-1 hover:shadow-lg"
                    >
                        <AppLogo />
                    </Link>
                    <p class="text-sm leading-relaxed text-white/90">
                        ECOLEARN LMS is a free and open-source platform empowering students and educators to learn and teach climate science and sustainability.
                    </p>
                </div>

                <div>
                    <h3 class="text-lg font-semibold mb-3">Navigation</h3>
                    <ul class="space-y-2 text-sm text-white/90">
                        <li><a href="/" class="transition duration-200 hover:text-white hover:translate-x-1 inline-block">Home</a></li>
                        <li><a href="/courses" class="transition duration-200 hover:text-white hover:translate-x-1 inline-block">Courses</a></li>
                        <li><a href="/login" class="transition duration-200 hover:text-white hover:translate-x-1 inline-block">Login</a></li>
                        <li><a href="/register" class="transition duration-200 hover:text-white hover:translate-x-1 inline-block">Sign up</a></li>
                    </ul>
                </div>

                <div>
                    <h3 class="text-lg font-semibold mb-3">Resources</h3>
                    <ul class="space-y-2 text-sm text-white/90">
                        <li><a href="/#about" class="transition duration-200 hover:text-white hover:translate-x-1 inline-block">About ECOLEARN</a></li>
                        <li><a href="/courses" class="transition duration-200 hover:text-white hover:translate-x-1 inline-block">Browse courses</a></li>
                        <li><a href="/login" class="transition duration-200 hover:text-white hover:translate-x-1 inline-block">Student portal</a></li>
                        <li><a href="/login" class="transition duration-200 hover:text-white hover:translate-x-1 inline-block">Teacher portal</a></li>
                    </ul>
                </div>

                <div>
                    <h3 class="text-lg font-semibold mb-3">Get in touch</h3>
                    <ul class="space-y-2 text-sm text-white/90">
                        <li class="flex items-start gap-2 transition duration-200 hover:translate-x-1">
                            <span class="font-semibold">Email:</span>
                            <a href="mailto:hello@ecolearn.com" class="hover:text-white">hello@ecolearn.com</a>
                        </li>
                        <li class="flex items-start gap-2 transition duration-200 hover:translate-x-1">
                            <span class="font-semibold">Address:</span>
                            <span>123 Greenway, Sustainability City</span>
                        </li>
                    </ul>
                </div>
            </div>
            <div class="border-t border-white/20">
                <div class="mx-auto max-w-7xl px-6 py-4 lg:px-12 text-sm text-white/80 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <span>&copy; {{ new Date().getFullYear() }} ECOLEARN. All rights reserved.</span>
                    <span>Learn. Act. Sustain.</span>
                </div>
            </div>
        </footer>
    </div>
</template>
