<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { GraduationCap, Users, Mail, User as UserIcon, ShieldCheck, Trash2 } from 'lucide-vue-next';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { SidebarTrigger } from '@/components/ui/sidebar';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import UserMenuContent from '@/components/UserMenuContent.vue';
import { useInitials } from '@/composables/useInitials';
import { computed, ref } from 'vue';

interface UserCard {
    id: number;
    name: string;
    email: string;
    username: string | null;
    avatar?: string | null;
    role: string;
    status: string;
    first_name: string | null;
    last_name: string | null;
    created_at: string | null;
    created_at_human: string | null;
}

const props = defineProps<{
    users: UserCard[];
}>();

const totalUsers = computed(() => props.users.length);
const totalTeachers = computed(
    () => props.users.filter((u) => u.role === 'teacher').length,
);
const totalStudents = computed(
    () => props.users.filter((u) => u.role === 'student').length,
);

type RoleFilter = 'all' | 'teacher' | 'student';
const activeFilter = ref<RoleFilter>('all');

const filteredUsers = computed(() => {
    if (activeFilter.value === 'all') {
        return props.users;
    }
    return props.users.filter((user) => user.role === activeFilter.value);
});

const page = usePage();
const authUser = computed(() => page.props.auth?.user);
const userName = computed(
    () => authUser.value?.name || authUser.value?.first_name || 'Admin',
);
const { getInitials } = useInitials();
const userInitials = computed(() =>
    authUser.value ? getInitials(authUser.value.name) : 'A',
);

function deleteUser(userId: number): void {
    if (!confirm('Are you sure you want to delete this user? They will be archived.')) {
        return;
    }

    router.delete(`/admin/users/${userId}`, {
        onSuccess: () => {
            router.reload({ only: ['users'] });
        },
        onError: (errors) => {
            if (errors.error) {
                alert(errors.error);
            }
        },
    });
}
</script>

<template>
    <AppLayout>
        <Head title="User Management" />

        <!-- Navbar (same style as Teachers page) -->
        <nav
            class="absolute top-0 left-0 right-0 z-50 border-b border-green-200 bg-white/80 backdrop-blur-sm"
        >
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-6">
                <div class="flex items-center gap-3">
                    <SidebarTrigger class="shrink-0 text-slate-700 hover:text-emerald-700 hover:bg-emerald-50" />
                    <Users class="h-5 w-5 text-green-700" />
                    <h2 class="text-lg font-semibold text-green-800">
                        Users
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
                                        v-if="authUser?.avatar"
                                        :src="authUser.avatar"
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
                            <UserMenuContent v-if="authUser" :user="authUser" />
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
            </div>
        </nav>

        <div
            class="min-h-[calc(100vh-4rem)] bg-gradient-to-b from-emerald-50 via-white to-emerald-50 py-10"
        >
            <div class="mx-auto max-w-6xl px-6 space-y-8 pt-4">
                <!-- Header -->
                <header
                    class="flex flex-col gap-4 rounded-3xl border border-emerald-100/80 bg-white/95 px-6 py-6 shadow-sm md:flex-row md:items-center md:justify-between"
                >
                    <div>
                        <p
                            class="text-xs font-semibold uppercase tracking-[0.35em] text-emerald-700"
                        >
                            User Management
                        </p>
                        <h1 class="text-2xl font-semibold text-slate-900">
                            All Students &amp; Teachers
                        </h1>
                    </div>
                </header>

                <!-- Summary cards -->
                <section class="grid gap-4 md:grid-cols-3">
                    <article
                        class="flex items-center justify-between rounded-2xl border border-emerald-100 bg-white/95 p-4 shadow-sm transition-all duration-150 hover:border-emerald-500 hover:-translate-y-1 hover:shadow-lg"
                    >
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">
                                Total Users
                            </p>
                            <p class="mt-1 text-2xl font-semibold text-slate-900">
                                {{ totalUsers }}
                            </p>
                        </div>
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600"
                        >
                            <Users class="h-5 w-5" />
                        </div>
                    </article>

                    <article
                        class="flex items-center justify-between rounded-2xl border border-emerald-100 bg-white/95 p-4 shadow-sm transition-all duration-150 hover:border-emerald-500 hover:-translate-y-1 hover:shadow-lg"
                    >
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">
                                Teachers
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

                    <article
                        class="flex items-center justify-between rounded-2xl border border-emerald-100 bg-white/95 p-4 shadow-sm transition-all duration-150 hover:border-emerald-500 hover:-translate-y-1 hover:shadow-lg"
                    >
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">
                                Students
                            </p>
                            <p class="mt-1 text-2xl font-semibold text-slate-900">
                                {{ totalStudents }}
                            </p>
                        </div>
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600"
                        >
                            <UserIcon class="h-5 w-5" />
                        </div>
                    </article>
                </section>

                <!-- User cards -->
                <section class="space-y-4">
                    <h2 class="flex items-center gap-2 text-lg font-semibold text-slate-900">
                        <Users class="h-5 w-5 text-emerald-600" />
                        User Directory
                    </h2>

                    <!-- Filter pills -->
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <button
                            type="button"
                            class="rounded-full border px-3 py-1 font-semibold transition"
                            :class="
                                activeFilter === 'all'
                                    ? 'border-emerald-500 bg-emerald-600 text-white shadow-sm'
                                    : 'border-slate-200 bg-white text-slate-700 hover:border-emerald-400 hover:text-emerald-700'
                            "
                            @click="activeFilter = 'all'"
                        >
                            All
                        </button>
                        <button
                            type="button"
                            class="rounded-full border px-3 py-1 font-semibold transition"
                            :class="
                                activeFilter === 'teacher'
                                    ? 'border-emerald-500 bg-emerald-600 text-white shadow-sm'
                                    : 'border-slate-200 bg-white text-slate-700 hover:border-emerald-400 hover:text-emerald-700'
                            "
                            @click="activeFilter = 'teacher'"
                        >
                            Teachers
                        </button>
                        <button
                            type="button"
                            class="rounded-full border px-3 py-1 font-semibold transition"
                            :class="
                                activeFilter === 'student'
                                    ? 'border-emerald-500 bg-emerald-600 text-white shadow-sm'
                                    : 'border-slate-200 bg-white text-slate-700 hover:border-emerald-400 hover:text-emerald-700'
                            "
                            @click="activeFilter = 'student'"
                        >
                            Students
                        </button>
                    </div>

                    <div
                        v-if="filteredUsers.length"
                        class="grid gap-6 md:grid-cols-2 xl:grid-cols-3"
                    >
                        <article
                            v-for="user in filteredUsers"
                            :key="user.id"
                            class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white/95 p-5 shadow-sm transition-all duration-150 hover:border-emerald-500 hover:-translate-y-1 hover:shadow-lg"
                        >
                            <div class="flex items-start gap-3">
                                <Avatar class="h-12 w-12">
                                    <AvatarImage v-if="user.avatar" :src="user.avatar" :alt="user.name" />
                                    <AvatarFallback class="bg-emerald-100 text-emerald-700 font-semibold">
                                        {{ getInitials(user.name) }}
                                    </AvatarFallback>
                                </Avatar>
                                <div class="space-y-1">
                                    <h3 class="text-base font-semibold text-slate-900">
                                        {{ user.name }}
                                    </h3>
                                    <p class="text-xs text-slate-500">
                                        {{ user.email }}
                                    </p>
                                    <p class="text-xs text-slate-400">
                                        Username:
                                        <span class="font-medium text-slate-700">
                                            {{ user.username }}
                                        </span>
                                    </p>
                                    <p class="text-xs text-slate-400">
                                        Role:
                                        <span class="font-medium text-emerald-700">
                                            {{ user.role }}
                                        </span>
                                        •
                                        <span
                                            class="font-medium"
                                            :class="user.status === 'approved' ? 'text-emerald-700' : 'text-amber-600'"
                                        >
                                            {{ user.status }}
                                        </span>
                                    </p>
                                    <p v-if="user.created_at_human" class="text-xs text-slate-400">
                                        Joined {{ user.created_at_human }}
                                    </p>
                                </div>
                            </div>

                            <div class="mt-4 flex items-center justify-between">
                                <div class="flex items-center gap-3 text-xs text-slate-400">
                                    <span class="inline-flex items-center gap-1">
                                        <ShieldCheck class="h-3.5 w-3.5 text-emerald-500" />
                                        <span class="capitalize">{{ user.role }}</span>
                                    </span>
                                </div>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    class="border-red-600 text-red-700 hover:bg-red-50"
                                    @click="deleteUser(user.id)"
                                >
                                    <Trash2 class="h-3 w-3 mr-1" />
                                    Delete
                                </Button>
                            </div>
                        </article>
                    </div>

                    <div
                        v-else
                        class="flex items-center justify-center rounded-2xl border border-dashed border-slate-200 bg-white/70 p-10 text-sm text-slate-500"
                    >
                        No users found.
                    </div>
                </section>
            </div>
        </div>
    </AppLayout>
</template>


