<script setup lang="ts">
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader } from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import teacherRoutes from '@/routes/teacher';
import { type NavItem } from '@/types';
import { BookOpen, GraduationCap, LayoutGrid, Users, Home, Clock, UserCheck, Plus, BookCheck, Star, CheckCircle2 } from 'lucide-vue-next';
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppLogo from './AppLogo.vue';

const page = usePage();
const userRole = computed(() => page.props.auth?.user?.role);

const adminNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard().url,
        icon: LayoutGrid,
    },
    {
        title: 'Users',
        href: '/admin/users',
        icon: Users,
    },
    {
        title: 'Courses',
        href: '/admin/courses',
        icon: BookOpen,
    },
    {
        title: 'Teachers',
        href: '/admin/teachers',
        icon: GraduationCap,
    },
];

const teacherNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: teacherRoutes.dashboard().url,
        icon: LayoutGrid,
    },
    {
        title: 'My Courses',
        href: teacherRoutes.courses.index().url,
        icon: BookOpen,
    },
    {
        title: 'Pending Courses',
        href: teacherRoutes.courses.pending().url,
        icon: Clock,
    },
    {
        title: 'Finished Courses',
        href: '/teacher/courses/finished',
        icon: CheckCircle2,
    },
    {
        title: 'Enrollments',
        href: '/teacher/enrollments',
        icon: UserCheck,
    },
    {
        title: 'My Ratings',
        href: '/teacher/ratings',
        icon: Star,
    },
];

const studentNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: '/student/dashboard',
        icon: LayoutGrid,
    },
    {
        title: 'Enroll Course',
        href: '/student/enroll',
        icon: Plus,
    },
    {
        title: 'Pending Courses',
        href: '/student/pending-courses',
        icon: Clock,
    },
    {
        title: 'My Courses',
        href: '/student/my-courses',
        icon: BookCheck,
    },
    {
        title: 'Finished Courses',
        href: '/student/finished-courses',
        icon: CheckCircle2,
    },
    {
        title: 'Rate Teacher',
        href: '/student/rate-teacher',
        icon: Star,
    },
];

const mainNavItems = computed(() => {
    if (userRole.value === 'teacher') {
        return teacherNavItems;
    }
    if (userRole.value === 'student') {
        return studentNavItems;
    }
    return adminNavItems;
});

const dashboardUrl = computed(() => {
    if (userRole.value === 'teacher') {
        return teacherRoutes.dashboard().url;
    }
    if (userRole.value === 'student') {
        return '/student/dashboard';
    }
    return dashboard().url;
});

const sidebarLabel = computed(() => {
    if (userRole.value === 'teacher') {
        return 'Teacher Portal';
    }
    if (userRole.value === 'student') {
        return 'Student Portal';
    }
    return 'Admin Dashboard';
});
</script>

<template>
    <Sidebar
        collapsible="offcanvas"
        variant="inset"
        class="text-slate-900"
        style="--sidebar-background: transparent;"
    >
        <SidebarHeader class="gap-3 px-6 pb-3 pt-4">
            <div
                class="w-full rounded-[32px] border border-emerald-200/70 p-4 shadow-[0_20px_45px_rgba(22,126,87,0.12)]"
                style="background-color: hsl(150 40% 96%);"
            >
                <Link :href="dashboardUrl" class="contents">
                            <AppLogo />
                        </Link>
            </div>
            <p class="text-[0.65rem] font-semibold uppercase tracking-[0.35em] text-emerald-800">
                {{ sidebarLabel }}
            </p>
        </SidebarHeader>

        <SidebarContent
            class="flex flex-1 flex-col gap-4 px-5 pb-6 text-slate-900 rounded-[32px] border border-emerald-300 bg-white/95 shadow-[0_18px_45px_rgba(16,185,129,0.12)] mx-2 my-2"
        >
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter class="px-5 pb-6 pt-6">
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
