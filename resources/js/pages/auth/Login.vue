<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import AuthBase from '@/layouts/AuthLayout.vue';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { Form, Head } from '@inertiajs/vue3';
import { Check, Eye, EyeOff } from 'lucide-vue-next';
import { ref } from 'vue';

defineProps<{
    status?: string;
    error?: string;
    canResetPassword: boolean;
    canRegister: boolean;
}>();

const showPassword = ref(false);
</script>

<template>
    <AuthBase>
        <Head title="ECOLEARN - Login" />

        <div
            v-if="status"
            class="pointer-events-none fixed inset-x-0 top-5 z-40 flex justify-center"
        >
            <div
                class="pointer-events-auto inline-flex max-w-xl items-center justify-center rounded-full border border-green-300 bg-white px-6 py-3 text-center text-sm font-medium text-green-700 shadow-[0_18px_40px_rgba(16,185,129,0.35)]"
        >
            {{ status }}
            </div>
        </div>

        <div
            v-if="error"
            class="mb-4 rounded-lg border border-red-300 bg-red-50 p-4 text-center text-sm font-medium text-red-700"
        >
            {{ error }}
        </div>

        <div class="mb-6 text-center">
            <h1 class="text-2xl font-bold text-green-600">Welcome to ECOLEARN</h1>
        </div>

        <Form
            v-bind="store.form()"
            :reset-on-success="['password']"
            v-slot="{ errors, processing }"
            class="flex flex-col gap-6"
        >
            <div class="grid gap-6">
                <div class="grid gap-2">
                    <Label for="email" class="text-sm font-medium text-neutral-600"
                        >Email or Username</Label
                    >
                    <Input
                        id="email"
                        type="text"
                        name="email"
                        required
                        autofocus
                        :tabindex="1"
                        autocomplete="username"
                        placeholder="Enter your email or username"
                        class="border-green-500 text-neutral-900 placeholder:text-neutral-500 focus-visible:border-green-600 focus-visible:ring-green-600/30"
                    />
                    <InputError :message="errors.email" />
                </div>

                <div class="grid gap-2">
                    <Label for="password" class="text-sm font-medium text-neutral-600"
                        >Password</Label
                    >
                    <div class="relative">
                    <Input
                        id="password"
                            :type="showPassword ? 'text' : 'password'"
                        name="password"
                        required
                        :tabindex="2"
                        autocomplete="current-password"
                        placeholder="Enter your password"
                            class="border-green-500 text-neutral-900 placeholder:text-neutral-500 focus-visible:border-green-600 focus-visible:ring-green-600/30 pr-10"
                    />
                        <button
                            type="button"
                            @click="showPassword = !showPassword"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-500 hover:text-green-600 transition-colors"
                            tabindex="-1"
                        >
                            <Eye v-if="!showPassword" class="h-4 w-4" />
                            <EyeOff v-else class="h-4 w-4" />
                        </button>
                    </div>
                    <InputError :message="errors.password" />
                </div>

                <Button
                    type="submit"
                    class="mt-4 w-full bg-green-600 hover:bg-green-700"
                    :tabindex="3"
                    :disabled="processing"
                    data-test="login-button"
                >
                    <Spinner v-if="processing" />
                    <Check v-else class="mr-2 h-4 w-4" />
                    Login
                </Button>
            </div>

            <div class="text-center text-sm" v-if="canRegister">
                <p class="text-gray-700">
                    Don't have an account?
                    <TextLink
                        :href="register()"
                        class="font-semibold text-green-700 underline underline-offset-4 hover:text-green-800"
                    >
                        Sign up here
                    </TextLink>
                </p>
            </div>
        </Form>
    </AuthBase>
</template>
