<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import AuthBase from '@/layouts/AuthLayout.vue';
import { login } from '@/routes';
import { store } from '@/routes/register';
import { Form, Head } from '@inertiajs/vue3';
import { Plus, Eye, EyeOff } from 'lucide-vue-next';
import { ref } from 'vue';

const showPassword = ref(false);
const showPasswordConfirmation = ref(false);
</script>

<template>
    <AuthBase>
        <Head title="ECOLEARN - Sign Up" />

        <div class="mb-6 text-center">
            <h1 class="text-2xl font-bold text-green-600">Join ECOLEARN</h1>
        </div>

        <Form
            v-bind="store.form()"
            :reset-on-success="['password', 'password_confirmation']"
            v-slot="{ errors, processing }"
            class="flex flex-col gap-6"
        >
            <div class="grid gap-6">
                <div class="grid gap-2">
                    <Label
                        for="first_name"
                        class="text-sm font-medium text-neutral-600"
                        >First Name</Label
                    >
                    <Input
                        id="first_name"
                        type="text"
                        required
                        autofocus
                        :tabindex="1"
                        autocomplete="given-name"
                        name="first_name"
                        placeholder="First Name"
                        class="border-green-500 text-neutral-900 placeholder:text-neutral-500 focus-visible:border-green-600 focus-visible:ring-green-600/30"
                    />
                    <InputError :message="errors.first_name" />
                </div>

                <div class="grid gap-2">
                    <Label
                        for="last_name"
                        class="text-sm font-medium text-neutral-600"
                        >Last Name</Label
                    >
                    <Input
                        id="last_name"
                        type="text"
                        required
                        :tabindex="2"
                        autocomplete="family-name"
                        name="last_name"
                        placeholder="Last Name"
                        class="border-green-500 text-neutral-900 placeholder:text-neutral-500 focus-visible:border-green-600 focus-visible:ring-green-600/30"
                    />
                    <InputError :message="errors.last_name" />
                </div>

                <div class="grid gap-2">
                    <Label
                        for="username"
                        class="text-sm font-medium text-neutral-600"
                        >Username</Label
                    >
                    <Input
                        id="username"
                        type="text"
                        required
                        :tabindex="3"
                        autocomplete="username"
                        name="username"
                        placeholder="Username"
                        class="border-green-500 text-neutral-900 placeholder:text-neutral-500 focus-visible:border-green-600 focus-visible:ring-green-600/30"
                    />
                    <InputError :message="errors.username" />
                </div>

                <div class="grid gap-2">
                    <Label
                        for="email"
                        class="text-sm font-medium text-neutral-600"
                        >Email Address</Label
                    >
                    <Input
                        id="email"
                        type="email"
                        required
                        :tabindex="4"
                        autocomplete="email"
                        name="email"
                        placeholder="Email Address"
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
                            required
                            :tabindex="5"
                            autocomplete="new-password"
                            name="password"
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

                <div class="grid gap-2">
                    <Label
                        for="password_confirmation"
                        class="text-sm font-medium text-neutral-600"
                        >Confirm Password</Label
                    >
                    <div class="relative">
                        <Input
                            id="password_confirmation"
                            :type="showPasswordConfirmation ? 'text' : 'password'"
                            required
                            :tabindex="6"
                            autocomplete="new-password"
                            name="password_confirmation"
                            placeholder="Confirm Password"
                            class="border-green-500 text-neutral-900 placeholder:text-neutral-500 focus-visible:border-green-600 focus-visible:ring-green-600/30 pr-10"
                        />
                        <button
                            type="button"
                            @click="showPasswordConfirmation = !showPasswordConfirmation"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-500 hover:text-green-600 transition-colors"
                            tabindex="-1"
                        >
                            <Eye v-if="!showPasswordConfirmation" class="h-4 w-4" />
                            <EyeOff v-else class="h-4 w-4" />
                        </button>
                    </div>
                    <InputError :message="errors.password_confirmation" />
                </div>

                <Button
                    type="submit"
                    class="mt-2 w-full bg-green-600 hover:bg-green-700"
                    tabindex="7"
                    :disabled="processing"
                    data-test="register-user-button"
                >
                    <Spinner v-if="processing" />
                    <Plus v-else class="mr-2 h-4 w-4" />
                    Create Account
                </Button>
            </div>

            <div class="text-center text-sm">
                <p class="text-gray-700">
                    Already have an account?
                    <TextLink
                        :href="login()"
                        class="font-semibold text-green-700 underline underline-offset-4 hover:text-green-800"
                        :tabindex="8"
                    >
                        Login here
                    </TextLink>
                </p>
            </div>
        </Form>
    </AuthBase>
</template>
