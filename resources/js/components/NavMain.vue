<script setup lang="ts">
import {
    SidebarGroup,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { urlIsActive } from '@/lib/utils';
import { type NavItem } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';

defineProps<{
    items: NavItem[];
}>();

const page = usePage();
</script>

<template>
    <SidebarGroup class="px-2 py-1">
        <SidebarMenu>
            <SidebarMenuItem v-for="item in items" :key="item.title">
                <SidebarMenuButton
                    as-child
                    :is-active="urlIsActive(item.href, page.url)"
                    :tooltip="item.title"
                    class="text-slate-900"
                >
                    <Link
                        :href="item.href"
                        class="group flex items-center gap-3 rounded-2xl px-3 py-2 text-sm font-semibold transition-all duration-150"
                        :class="[
                            urlIsActive(item.href, page.url)
                                ? 'bg-white text-emerald-700 shadow-[0_20px_35px_rgba(16,185,129,0.25)] border border-emerald-600'
                                : 'border border-transparent text-emerald-700 hover:border-emerald-600 hover:bg-white hover:text-slate-900 hover:-translate-y-0.5 hover:shadow-md',
                        ]"
                    >
                        <component
                            :is="item.icon"
                            :class="[
                                'size-4 transition duration-150',
                                urlIsActive(item.href, page.url)
                                    ? 'text-emerald-600'
                                    : 'text-emerald-600 group-hover:text-slate-900',
                            ]"
                        />
                        <span class="group-hover:text-slate-900">{{ item.title }}</span>
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarGroup>
</template>
