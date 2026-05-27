<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import AuthBase from '@/layouts/AuthLayout.vue';
import { dashboard, login } from '@/routes';
import { store } from '@/routes/login';
import { Form, Head } from '@inertiajs/vue3';
import { Check, Eye, EyeOff } from 'lucide-vue-next';
import { ref } from 'vue';

defineProps<{
    status?: string;
}>();

const showPassword = ref(false);
</script>

<template>
    <AuthBase>
        <Head title="ECOLEARN - Admin Login" />

        <div
            v-if="status"
            class="mb-4 text-center text-sm font-medium text-green-600"
        >
            {{ status }}
        </div>

        <div class="mb-6 text-center">
            <h1 class="text-2xl font-bold text-green-700">
                Welcome to ECOLEARN Admin
            </h1>
        </div>

        <Form
            v-bind="store.form()"
            :transform="(data) => ({ ...data, role: 'admin' })"
            :reset-on-success="['password']"
            v-slot="{ errors, processing }"
            class="flex flex-col gap-6"
        >
            <div class="grid gap-6">
                <div class="grid gap-2">
                    <Label for="email" class="text-sm font-medium text-neutral-600"
                        >Email Address</Label
                    >
                    <Input
                        id="email"
                        type="email"
                        name="email"
                        required
                        autofocus
                        autocomplete="email"
                        placeholder="Email address"
                        class="border-green-500 text-neutral-900 placeholder:text-neutral-500 focus-visible:border-green-600 focus-visible:ring-green-600/30"
                    />
                    <InputError :message="errors.email" />
                </div>

                <div class="grid gap-2">
                    <Label
                        for="password"
                        class="text-sm font-medium text-neutral-600"
                        >Password</Label
                    >
                    <div class="relative">
                        <Input
                            id="password"
                            :type="showPassword ? 'text' : 'password'"
                            name="password"
                            required
                            autocomplete="current-password"
                            placeholder="Password"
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
                    class="mt-2 w-full bg-green-600 hover:bg-green-700"
                    :disabled="processing"
                >
                    <Spinner v-if="processing" />
                    <Check v-else class="mr-2 h-4 w-4" />
                    Log in as Admin
                </Button>
            </div>

            <div class="text-center text-sm text-gray-700">
                Need to go back to the main site?
                <TextLink
                    :href="login()"
                    class="font-semibold text-green-700 underline underline-offset-4 hover:text-green-800"
                >
                    Return to regular login
                </TextLink>
            </div>
        </Form>
    </AuthBase>
</template>

