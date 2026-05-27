<script setup lang="ts">
import { home, login, register } from '@/routes';
import { Link, usePage } from '@inertiajs/vue3';
import { Check, Sprout, User } from 'lucide-vue-next';
import { computed } from 'vue';

defineProps<{
    title?: string;
    description?: string;
}>();

const page = usePage();
const currentUrl = computed(() => page.url);
const isLoginPage = computed(() => currentUrl.value.includes('/login'));
const isRegisterPage = computed(() => currentUrl.value.includes('/register'));
</script>

<template>
    <div
        class="flex min-h-svh flex-col items-center justify-center gap-6 bg-gradient-to-br from-green-50 to-green-100 p-6 md:p-10"
    >
        <!-- Logo -->
        <Link
            :href="isRegisterPage ? home() : register()"
            class="flex items-center gap-2 text-green-700 hover:text-green-800 transition-colors"
        >
            <div
                class="flex h-12 w-12 items-center justify-center rounded-2xl border border-green-200 shadow-lg shadow-green-500/20"
                style="background-color: hsl(150 40% 96%);"
            >
                <Sprout class="h-6 w-6 text-green-600" />
            </div>
            <span class="text-xl font-semibold">ECOLEARN</span>
        </Link>

        <div class="w-full max-w-md">
            <div
                class="flex flex-col gap-8 rounded-2xl bg-white p-8 shadow-xl"
            >
                <!-- Tabs -->
                <div class="flex gap-2">
                    <Link
                        :href="login()"
                        :class="[
                            'flex flex-1 items-center justify-center gap-2 rounded-lg px-4 py-3 text-sm font-medium transition-colors',
                            isLoginPage
                                ? 'bg-green-600 text-white'
                                : 'bg-white text-green-600 hover:bg-green-50',
                        ]"
                    >
                        <Check
                            v-if="isLoginPage"
                            class="h-4 w-4"
                        />
                        <User
                            v-else
                            class="h-4 w-4"
                        />
                        Login
                    </Link>
                    <Link
                        :href="register()"
                        :class="[
                            'flex flex-1 items-center justify-center gap-2 rounded-lg px-4 py-3 text-sm font-medium transition-colors',
                            isRegisterPage
                                ? 'bg-green-600 text-white'
                                : 'bg-white text-green-600 hover:bg-green-50',
                        ]"
                    >
                        <Check
                            v-if="isRegisterPage"
                            class="h-4 w-4"
                        />
                        <User
                            v-else
                            class="h-4 w-4"
                        />
                        Sign Up
                    </Link>
                </div>

                <!-- Content -->
                <div class="flex flex-col gap-6">
                    <slot />
                </div>

                <!-- Back to home link -->
                <div class="text-center">
                    <Link
                        :href="home()"
                        class="text-sm text-gray-500 hover:text-gray-700"
                    >
                        ← Back to home
                    </Link>
                </div>
            </div>
        </div>
    </div>
</template>
