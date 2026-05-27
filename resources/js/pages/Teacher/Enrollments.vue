<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import {
    UserCheck,
    Check,
    X as XIcon,
    Clock,
} from 'lucide-vue-next';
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

interface PendingEnrollment {
    id: number;
    course: {
        id: number;
        title: string;
        image: string | null;
    };
    student: {
        id: number;
        name: string;
        email: string;
        avatar?: string | null;
    };
    students_count?: number;
    max_students?: number;
    is_full?: boolean;
    requested_at?: string;
}

interface Props {
    pendingEnrollments: PendingEnrollment[];
}

const props = defineProps<Props>();

const page = usePage();
const user = computed(() => page.props.auth?.user);
const userName = computed(() => user.value?.name || user.value?.first_name || 'Teacher');
const { getInitials: getInitialsFn } = useInitials();
const userInitials = computed(() => user.value ? getInitialsFn(user.value.name) : 'T');

function getInitials(name: string): string {
    return getInitialsFn(name);
}

const selectedEnrollment = ref<PendingEnrollment | null>(null);
const showRejectModal = ref(false);

const rejectForm = useForm({
    rejection_reason: '',
});

function openRejectModal(enrollment: PendingEnrollment): void {
    selectedEnrollment.value = enrollment;
    rejectForm.reset();
    showRejectModal.value = true;
}

function closeRejectModal(): void {
    showRejectModal.value = false;
    selectedEnrollment.value = null;
    rejectForm.reset();
}

function approveEnrollment(enrollmentId: number): void {
    router.post(`/teacher/enrollments/${enrollmentId}/approve`, {}, {
        onSuccess: () => {
            router.reload();
        },
    });
}

function rejectEnrollment(): void {
    if (!selectedEnrollment.value) {
        return;
    }

    rejectForm.post(`/teacher/enrollments/${selectedEnrollment.value.id}/reject`, {
        onSuccess: () => {
            closeRejectModal();
            router.reload();
        },
    });
}
</script>

<template>
    <AppLayout>
        <Head title="Enrollment Requests" />

        <!-- Navbar -->
        <nav class="absolute top-0 left-0 right-0 z-50 border-b border-green-200 bg-white/80 backdrop-blur-sm">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-6">
                <div class="flex items-center gap-3">
                    <SidebarTrigger class="shrink-0 text-slate-700 hover:text-emerald-700 hover:bg-emerald-50" />
                    <UserCheck class="h-5 w-5 text-green-700" />
                    <h2 class="text-lg font-semibold text-green-800">Enrollment Requests</h2>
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
            <div class="container mx-auto px-4 py-8 max-w-7xl">
                <!-- Header -->
                <div class="mb-8">
                    <h1 class="text-3xl font-bold text-slate-900">Enrollment Requests</h1>
                    <p class="text-sm text-slate-600 mt-2">Review and approve student enrollment requests</p>
                </div>

            <!-- Pending Enrollments -->
            <div v-if="pendingEnrollments.length > 0">
                <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    <div
                        v-for="enrollment in pendingEnrollments"
                        :key="enrollment.id"
                        class="rounded-xl border border-gray-200 bg-white p-6 hover:shadow-md transition-shadow"
                    >
                        <div class="flex items-start gap-4 mb-4">
                            <img
                                v-if="enrollment.course.image"
                                :src="enrollment.course.image"
                                :alt="enrollment.course.title"
                                class="h-20 w-20 rounded-lg object-cover"
                            />
                            <div class="flex-1 min-w-0">
                                <h3 class="font-semibold text-slate-900 line-clamp-2 mb-1">{{ enrollment.course.title }}</h3>
                                <p class="text-xs text-slate-500">Requested {{ enrollment.requested_at }}</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-3 mb-4 pb-4 border-b border-gray-100">
                            <Avatar class="h-10 w-10">
                                <AvatarImage v-if="enrollment.student.avatar" :src="enrollment.student.avatar" />
                                <AvatarFallback class="bg-emerald-100 text-emerald-700">
                                    {{ getInitials(enrollment.student.name) }}
                                </AvatarFallback>
                            </Avatar>
                            <div class="flex-1 min-w-0">
                                <p class="font-medium text-slate-900">{{ enrollment.student.name }}</p>
                                <p class="text-xs text-slate-600 truncate">{{ enrollment.student.email }}</p>
                            </div>
                        </div>

                        <div class="mb-4 pb-4 border-b border-gray-100">
                            <p class="text-xs text-slate-600 mb-1">
                                Students: {{ enrollment.students_count || 0 }}/{{ enrollment.max_students || 30 }}
                            </p>
                            <div v-if="enrollment.is_full" class="mt-2">
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700 border border-red-200">
                                    Course Full
                                </span>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <Button
                                class="flex-1 bg-green-600 text-white hover:bg-green-700 disabled:bg-gray-400 disabled:cursor-not-allowed"
                                :disabled="enrollment.is_full"
                                @click="approveEnrollment(enrollment.id)"
                            >
                                <Check class="h-4 w-4 mr-2" />
                                {{ enrollment.is_full ? 'Course Full' : 'Approve' }}
                            </Button>
                            <Button
                                variant="outline"
                                class="flex-1 border-red-500 text-red-700 hover:bg-red-50"
                                @click="openRejectModal(enrollment)"
                            >
                                <XIcon class="h-4 w-4 mr-2" />
                                Reject
                            </Button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Empty State -->
            <div v-else class="text-center py-12">
                <UserCheck class="h-12 w-12 mx-auto mb-4 text-slate-300" />
                <p class="text-slate-500">No pending enrollment requests.</p>
            </div>
            </div>
        </div>

        <!-- Reject Modal -->
        <div
            v-if="showRejectModal && selectedEnrollment"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 px-4"
            @click.self="closeRejectModal"
        >
            <div class="w-full max-w-md rounded-3xl border border-red-200 bg-white p-6 shadow-2xl">
                <header class="mb-4 flex items-center justify-between">
                    <h2 class="text-xl font-semibold text-slate-900">Reject Enrollment</h2>
                    <button
                        type="button"
                        class="rounded-full p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                        @click="closeRejectModal"
                    >
                        <XIcon class="h-4 w-4" />
                    </button>
                </header>

                <div class="mb-4">
                    <p class="text-sm text-slate-600 mb-4">
                        Are you sure you want to reject <strong>{{ selectedEnrollment.student.name }}</strong>'s enrollment request for <strong>{{ selectedEnrollment.course.title }}</strong>?
                    </p>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">
                        Rejection Reason (Optional)
                    </label>
                    <textarea
                        v-model="rejectForm.rejection_reason"
                        rows="3"
                        placeholder="Enter reason for rejection..."
                        class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-slate-700 focus:border-red-500 focus:outline-none focus:ring-1 focus:ring-red-500"
                    ></textarea>
                </div>

                <div class="flex items-center justify-end gap-3">
                    <Button
                        type="button"
                        variant="outline"
                        class="border-slate-300 text-slate-700 hover:bg-slate-50"
                        @click="closeRejectModal"
                    >
                        Cancel
                    </Button>
                    <Button
                        type="button"
                        class="bg-red-600 text-white hover:bg-red-700"
                        :disabled="rejectForm.processing"
                        @click="rejectEnrollment"
                    >
                        {{ rejectForm.processing ? 'Rejecting...' : 'Reject Enrollment' }}
                    </Button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>


