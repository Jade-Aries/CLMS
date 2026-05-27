<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Form, Head, usePage } from '@inertiajs/vue3';
import { GraduationCap, Users, BookOpen, ArrowRight, Mail, User, Star } from 'lucide-vue-next';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { SidebarTrigger } from '@/components/ui/sidebar';
import UserMenuContent from '@/components/UserMenuContent.vue';
import { useInitials } from '@/composables/useInitials';
import { ref, computed } from 'vue';

interface TeacherCard {
    id: number;
    name: string;
    email: string;
    username: string | null;
    avatar?: string | null;
    status: string;
    role: string;
    first_name: string | null;
    last_name: string | null;
    created_at: string | null;
    created_at_human: string | null;
    courses_count: number;
    students_count: number;
    avg_rating: number;
    total_ratings: number;
}

const props = defineProps<{
    teachers: TeacherCard[];
}>();

const showCreate = ref(false);
const selectedTeacher = ref<TeacherCard | null>(null);
const totalTeachers = computed(() => props.teachers.length);

const page = usePage();
const user = computed(() => page.props.auth?.user);
const userName = computed(
    () => user.value?.name || user.value?.first_name || 'Admin',
);
const { getInitials: getInitialsFn } = useInitials();
const userInitials = computed(() =>
    user.value ? getInitialsFn(user.value.name) : 'A',
);
</script>

<template>
    <AppLayout>
        <Head title="Teacher Management" />

        <!-- Navbar (same style as Admin Dashboard) -->
        <nav
            class="absolute top-0 left-0 right-0 z-50 border-b border-green-200 bg-white/80 backdrop-blur-sm"
        >
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-6">
                <div class="flex items-center gap-3">
                    <SidebarTrigger class="shrink-0 text-slate-700 hover:text-emerald-700 hover:bg-emerald-50" />
                    <GraduationCap class="h-5 w-5 text-green-700" />
                    <h2 class="text-lg font-semibold text-green-800">
                        Teachers
                    </h2>
                </div>
                <div class="flex items-center gap-4">
                    <span class="text-sm font-medium text-gray-700">
                        {{ userName }}
                    </span>
                    <DropdownMenu>
                        <DropdownMenuTrigger as-child>
                            <Button
                                variant="ghost"
                                class="relative h-10 w-10 rounded-full"
                            >
                                <Avatar class="h-10 w-10">
                                    <AvatarImage
                                        v-if="user?.avatar"
                                        :src="user.avatar"
                                        :alt="userName"
                                    />
                                    <AvatarFallback
                                        class="bg-green-100 text-green-700"
                                    >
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

        <div
            class="min-h-[calc(100vh-4rem)] bg-gradient-to-b from-emerald-50 via-white to-emerald-50 py-10"
        >
            <div class="mx-auto max-w-6xl px-6 space-y-8 pt-10">
                <!-- Header -->
                <header
                    class="flex flex-col gap-4 rounded-3xl border border-emerald-100/80 bg-white/95 px-6 py-6 shadow-sm md:flex-row md:items-center md:justify-between"
                >
                    <div>
                        <p
                            class="text-xs font-semibold uppercase tracking-[0.35em] text-emerald-700"
                        >
                            Teacher Management
                        </p>
                        <h1 class="text-2xl font-semibold text-slate-900">
                            Welcome back, Admin
                        </h1>
                    </div>
                    <div>
                        <button
                            type="button"
                            @click="showCreate = true"
                            class="inline-flex items-center gap-2 rounded-full bg-emerald-600 px-5 py-2 text-sm font-semibold text-white shadow-[0_18px_40px_rgba(16,185,129,0.35)] transition hover:bg-emerald-700"
                        >
                            <GraduationCap class="h-4 w-4" />
                            Add Teacher
                        </button>
                    </div>
                </header>

                <!-- Small admin dashboard summary -->
                <section class="grid gap-4 md:grid-cols-3">
                    <article
                        class="flex items-center justify-between rounded-2xl border border-emerald-100 bg-white/95 p-4 shadow-sm transition-all duration-150 hover:border-emerald-500 hover:-translate-y-1 hover:shadow-lg"
                    >
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">
                                Total Teachers
                            </p>
                            <p class="mt-1 text-2xl font-semibold text-slate-900">
                                {{ totalTeachers }}
                            </p>
                        </div>
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600"
                        >
                            <GraduationCap class="h-5 w-5" />
                        </div>
                    </article>
                </section>

                <!-- Teacher cards -->
                <section class="space-y-4">
                    <h2 class="flex items-center gap-2 text-lg font-semibold text-slate-900">
                        <GraduationCap class="h-5 w-5 text-emerald-600" />
                        Teacher Management
                    </h2>

                    <div
                        v-if="teachers.length"
                        class="grid gap-6 md:grid-cols-2 xl:grid-cols-3"
                    >
                        <article
                            v-for="teacher in teachers"
                            :key="teacher.id"
                            class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white/95 p-5 shadow-sm transition-all duration-150 hover:border-emerald-500 hover:-translate-y-1 hover:shadow-lg"
                        >
                            <div class="flex items-start gap-3">
                                <Avatar class="h-12 w-12">
                                    <AvatarImage v-if="teacher.avatar" :src="teacher.avatar" :alt="teacher.name" />
                                    <AvatarFallback class="bg-emerald-100 text-emerald-700 font-semibold">
                                        {{ getInitialsFn(teacher.name) }}
                                    </AvatarFallback>
                                </Avatar>
                                <div class="space-y-1">
                                    <h3 class="text-base font-semibold text-slate-900">
                                        {{ teacher.name }}
                                    </h3>
                                    <p class="text-xs text-slate-500">
                                        {{ teacher.email }}
                                    </p>
                                    <p class="text-xs text-slate-400">
                                        Username:
                                        <span class="font-medium text-slate-700">
                                            {{ teacher.username }}
                                        </span>
                                    </p>
                                    <p v-if="teacher.created_at_human" class="text-xs text-slate-400">
                                        Joined {{ teacher.created_at_human }}
                                    </p>
                                </div>
                            </div>

                            <div class="mt-4 flex items-center justify-between text-xs text-slate-400">
                                <div class="flex items-center gap-3">
                                    <span class="inline-flex items-center gap-1">
                                        <BookOpen class="h-3.5 w-3.5 text-emerald-500" />
                                        <span>{{ teacher.courses_count }} {{ teacher.courses_count === 1 ? 'course' : 'courses' }}</span>
                                    </span>
                                    <span class="inline-flex items-center gap-1">
                                        <Users class="h-3.5 w-3.5 text-sky-500" />
                                        <span>{{ teacher.students_count }} {{ teacher.students_count === 1 ? 'student' : 'students' }}</span>
                                    </span>
                                    <span v-if="teacher.total_ratings > 0" class="inline-flex items-center gap-1">
                                        <Star class="h-3.5 w-3.5 text-yellow-500 fill-yellow-500" />
                                        <span class="font-semibold text-slate-700">{{ teacher.avg_rating }}/5</span>
                                        <span class="text-slate-500">({{ teacher.total_ratings }})</span>
                                    </span>
                                </div>
                            </div>

                            <div class="mt-4 flex items-center justify-between gap-2">
                                <button
                                    type="button"
                                    @click="selectedTeacher = teacher"
                                    class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50"
                                >
                                    View Profile
                                    <ArrowRight class="h-3 w-3" />
                                </button>
                            </div>
                        </article>
                    </div>

                    <div
                        v-else
                        class="flex items-center justify-center rounded-2xl border border-dashed border-slate-200 bg-white/70 p-10 text-sm text-slate-500"
                    >
                        No teachers yet. Click
                        <span class="mx-1 font-semibold text-emerald-700">Add Teacher</span>
                        to create the first teacher account.
                    </div>
                </section>
            </div>
        </div>

        <!-- Create teacher modal -->
        <div
            v-if="showCreate"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/30 px-4"
            @click.self="showCreate = false"
        >
            <div
                class="w-full max-w-3xl rounded-3xl border border-emerald-200/80 bg-white/95 p-8 shadow-[0_24px_60px_rgba(15,118,110,0.45)]"
            >
                <header class="mb-6 space-y-2">
                    <p
                        class="text-xs font-semibold uppercase tracking-[0.35em] text-emerald-700"
                    >
                        Admin Panel
                    </p>
                    <h2 class="text-2xl font-semibold text-slate-900">
                        Create Teacher Account
                    </h2>
                    <p class="text-sm text-slate-500">
                        Fill in the details below to create a teacher account.
                    </p>
                </header>

                <Form
                    action="/admin/teachers"
                    method="post"
                    v-slot="{ errors, processing }"
                    class="space-y-6"
                    @success="showCreate = false"
                >
                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="first_name">First name</Label>
                            <Input
                                id="first_name"
                                name="first_name"
                                required
                                autocomplete="given-name"
                                placeholder="First name"
                            />
                            <InputError :message="errors.first_name" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="last_name">Last name</Label>
                            <Input
                                id="last_name"
                                name="last_name"
                                required
                                autocomplete="family-name"
                                placeholder="Last name"
                            />
                            <InputError :message="errors.last_name" />
                        </div>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="username">Username</Label>
                            <Input
                                id="username"
                                name="username"
                                required
                                autocomplete="username"
                                placeholder="Username"
                            />
                            <InputError :message="errors.username" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="email_modal">Email address</Label>
                            <Input
                                id="email_modal"
                                name="email"
                                type="email"
                                required
                                autocomplete="email"
                                placeholder="Email address"
                            />
                            <InputError :message="errors.email" />
                        </div>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="password_modal">Password</Label>
                            <Input
                                id="password_modal"
                                name="password"
                                type="password"
                                required
                                autocomplete="new-password"
                                placeholder="Password"
                            />
                            <InputError :message="errors.password" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="password_confirmation_modal">
                                Confirm password
                            </Label>
                            <Input
                                id="password_confirmation_modal"
                                name="password_confirmation"
                                type="password"
                                required
                                autocomplete="new-password"
                                placeholder="Confirm password"
                            />
                        </div>
                    </div>

                    <div class="mt-4 flex items-center justify-end gap-3 pt-2">
                        <Button
                            type="button"
                            variant="outline"
                            class="px-4"
                            @click="showCreate = false"
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            class="bg-emerald-600 px-6 hover:bg-emerald-700"
                            :disabled="processing"
                        >
                            Create teacher
                        </Button>
                    </div>
                </Form>
            </div>
        </div>

        <!-- Teacher profile modal -->
        <div
            v-if="selectedTeacher"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/30 px-4"
            @click.self="selectedTeacher = null"
        >
            <div
                class="w-full max-w-3xl rounded-3xl border border-emerald-200/70 bg-white/95 p-8 shadow-[0_24px_60px_rgba(15,118,110,0.45)]"
            >
                <header class="mb-6 flex flex-col gap-2">
                    <p
                        class="text-xs font-semibold uppercase tracking-[0.35em] text-emerald-700"
                    >
                        Teacher Profile
                    </p>
                    <h2 class="text-2xl font-semibold text-slate-900">
                        {{ selectedTeacher?.name }}
                    </h2>
                    <p class="text-sm text-slate-500">
                        Teacher account created successfully.
                    </p>
                    <div class="flex items-center gap-3 pt-2">
                        <Avatar class="h-12 w-12">
                            <AvatarImage v-if="selectedTeacher?.avatar" :src="selectedTeacher.avatar" :alt="selectedTeacher?.name" />
                            <AvatarFallback class="bg-emerald-100 text-emerald-700 font-semibold">
                                {{ selectedTeacher?.name ? getInitialsFn(selectedTeacher.name) : 'T' }}
                            </AvatarFallback>
                        </Avatar>
                        <div class="text-sm text-slate-700">
                            <p class="font-semibold">{{ selectedTeacher?.name }}</p>
                            <p class="text-xs text-slate-500">{{ selectedTeacher?.email }}</p>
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
                            {{
                                selectedTeacher?.first_name
                            }}
                            {{ selectedTeacher?.last_name }}
                        </p>
                    </div>

                    <div class="space-y-1">
                        <p class="text-xs font-semibold uppercase text-slate-400">
                            Username
                        </p>
                        <p class="text-sm text-slate-900">
                            {{ selectedTeacher?.username }}
                        </p>
                    </div>

                    <div class="space-y-1">
                        <p class="text-xs font-semibold uppercase text-slate-400">
                            Email
                        </p>
                        <p class="flex items-center gap-2 text-sm text-slate-900">
                            <Mail class="h-4 w-4 text-emerald-600" />
                            {{ selectedTeacher?.email }}
                        </p>
                    </div>

                    <div class="space-y-1">
                        <p class="text-xs font-semibold uppercase text-slate-400">
                            Role
                        </p>
                        <p class="flex items-center gap-2 text-sm text-slate-900">
                            <GraduationCap class="h-4 w-4 text-emerald-600" />
                            {{ selectedTeacher?.role }}
                        </p>
                    </div>

                    <div class="space-y-1">
                        <p class="text-xs font-semibold uppercase text-slate-400">
                            Status
                        </p>
                        <p class="text-sm text-emerald-700 font-semibold">
                            {{ selectedTeacher?.status }}
                        </p>
                    </div>
                    <div class="space-y-1" v-if="selectedTeacher?.created_at">
                        <p class="text-xs font-semibold uppercase text-slate-400">
                            Created at
                        </p>
                        <p class="text-sm text-slate-900">
                            {{ selectedTeacher?.created_at }}
                        </p>
                    </div>
                </div>

                <div class="mt-6 flex items-center justify-end gap-3">
                    <Button
                        type="button"
                        variant="outline"
                        class="px-4"
                        @click="selectedTeacher = null"
                    >
                        Close
                    </Button>
                    <Button
                        :href="`/admin/teachers/${selectedTeacher?.id}`"
                        as="a"
                        class="bg-emerald-600 px-6 hover:bg-emerald-700"
                    >
                        Open full profile
                    </Button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>


