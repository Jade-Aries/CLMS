<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

</script>

<template>
    <AppLayout>
        <Head title="Create Teacher" />

        <div
            class="min-h-[calc(100vh-4rem)] bg-gradient-to-b from-emerald-50 via-white to-emerald-50 py-10"
        >
            <div class="mx-auto max-w-3xl px-6">
                <section
                    class="rounded-3xl border border-emerald-200/70 bg-white/95 p-8 shadow-[0_20px_45px_rgba(16,185,129,0.15)]"
                >
                    <header class="mb-6 space-y-2">
                        <p
                            class="text-xs font-semibold uppercase tracking-[0.35em] text-emerald-700"
                        >
                            Admin Panel
                        </p>
                        <h1 class="text-2xl font-semibold text-slate-900">
                            Create Teacher Account
                        </h1>
                        <p class="text-sm text-slate-500">
                            Fill in the details below to create a teacher account.
                        </p>
                    </header>

                    <Form
                        action="/admin/teachers"
                        method="post"
                        v-slot="{ errors, processing }"
                        class="space-y-6"
                    >
                        <div class="grid gap-4 md:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="first_name">First name</Label>
                                <Input
                                    id="first_name"
                                    name="first_name"
                                    required
                                    autocomplete="given-name"
                                    placeholder="First name"
                                />
                                <InputError :message="errors.first_name" />
                            </div>

                            <div class="grid gap-2">
                                <Label for="last_name">Last name</Label>
                                <Input
                                    id="last_name"
                                    name="last_name"
                                    required
                                    autocomplete="family-name"
                                    placeholder="Last name"
                                />
                                <InputError :message="errors.last_name" />
                            </div>
                        </div>

                        <div class="grid gap-4 md:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="username">Username</Label>
                                <Input
                                    id="username"
                                    name="username"
                                    required
                                    autocomplete="username"
                                    placeholder="Username"
                                />
                                <InputError :message="errors.username" />
                            </div>

                            <div class="grid gap-2">
                                <Label for="email">Email address</Label>
                                <Input
                                    id="email"
                                    name="email"
                                    type="email"
                                    required
                                    autocomplete="email"
                                    placeholder="Email address"
                                />
                                <InputError :message="errors.email" />
                            </div>
                        </div>

                        <div class="grid gap-4 md:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="password">Password</Label>
                                <Input
                                    id="password"
                                    name="password"
                                    type="password"
                                    required
                                    autocomplete="new-password"
                                    placeholder="Password"
                                />
                                <InputError :message="errors.password" />
                            </div>

                            <div class="grid gap-2">
                                <Label for="password_confirmation">
                                    Confirm password
                                </Label>
                                <Input
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    type="password"
                                    required
                                    autocomplete="new-password"
                                    placeholder="Confirm password"
                                />
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-3 pt-2">
                            <Button
                                type="submit"
                                class="bg-emerald-600 px-6 hover:bg-emerald-700"
                                :disabled="processing"
                            >
                                Create teacher
                            </Button>
                        </div>
                    </Form>
                </section>
            </div>
        </div>
    </AppLayout>
</template>


