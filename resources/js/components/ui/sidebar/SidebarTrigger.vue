<script setup lang="ts">
import type { HTMLAttributes } from 'vue'
import { cn } from '@/lib/utils'
import { Button } from '@/components/ui/button'
import { Menu } from 'lucide-vue-next'
import { useSidebar } from './utils'

const props = defineProps<{
  class?: HTMLAttributes['class']
}>()

const { toggleSidebar } = useSidebar()
</script>

<template>
  <Button
    data-sidebar="trigger"
    data-slot="sidebar-trigger"
    variant="ghost"
    size="icon"
    :class="cn('h-9 w-9 shrink-0 text-slate-700 hover:text-emerald-700 hover:bg-emerald-50 border border-transparent hover:border-emerald-200', props.class)"
    @click="toggleSidebar"
  >
    <Menu class="h-5 w-5" />
    <span class="sr-only">Toggle Sidebar</span>
  </Button>
</template>
