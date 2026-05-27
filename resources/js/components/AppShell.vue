<script setup lang="ts">
import { SidebarProvider } from '@/components/ui/sidebar';
import { usePage } from '@inertiajs/vue3';

interface Props {
    variant?: 'header' | 'sidebar';
}

defineProps<Props>();

const isOpen = usePage().props.sidebarOpen;
</script>

<template>
    <div
        v-if="variant === 'header'"
        class="flex min-h-screen w-full flex-col bg-gradient-to-br from-green-50 via-white to-green-50"
        style="background: linear-gradient(to bottom right, hsl(150 40% 96%), white, hsl(150 40% 96%));"
    >
        <slot />
    </div>
    <SidebarProvider
        v-else
        :default-open="isOpen"
        class="min-h-screen"
        style="background: linear-gradient(to bottom right, hsl(150 40% 96%), white, hsl(150 40% 96%));"
    >
        <slot />
    </SidebarProvider>
</template>
