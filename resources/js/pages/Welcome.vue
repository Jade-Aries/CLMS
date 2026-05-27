<script setup lang="ts">
import { dashboard, login, logout, register } from '@/routes';
import { Head, Link } from '@inertiajs/vue3';
import { Play, ArrowUpRight } from 'lucide-vue-next';
import heroThinkingImg from '../../../images/hero-thinking.jpg';
import AppLogo from '@/components/AppLogo.vue';

const heroThinkingImgSrc: string = heroThinkingImg;

withDefaults(
    defineProps<{
        canRegister: boolean;
    }>(),
    {
        canRegister: true,
    },
);
</script>

<template>
    <Head title="ECOLEARN - Master Climate Science & Sustainability">
        <link rel="preconnect" href="https://rsms.me/" />
        <link rel="stylesheet" href="https://rsms.me/inter/inter.css" />
    </Head>
    <div class="min-h-screen bg-[#e6faef] text-white">
        <!-- Header -->
        <header class="w-full sticky top-0 z-50 bg-white backdrop-blur-sm border-b border-white text-emerald-900">
            <nav class="mx-auto flex max-w-7xl items-center justify-between px-6 py-4 lg:px-12 lg:py-5 transition duration-200">
                <AppLogo />
                <div v-if="!$page.props.auth.user" class="flex items-center gap-3">
                    <Link
                        :href="login().url"
                        class="rounded-full border border-[#00af3c] bg-[#00af3c] px-5 py-2 text-sm font-semibold text-white transition duration-200 ease-out hover:border-[#009630] hover:bg-[#009630] hover:scale-105"
                    >
                        Login
                    </Link>
                </div>
                <div v-else class="flex items-center gap-3">
                    <Link
                        v-if="$page.props.auth.user?.role === 'admin'"
                        :href="dashboard().url"
                        class="rounded-full border border-[#00af3c] bg-[#00af3c] px-5 py-2 text-sm font-semibold text-white transition duration-200 ease-out hover:border-[#009630] hover:bg-[#009630] hover:scale-105"
                    >
                        Dashboard
                    </Link>
                    <Link
                        :href="logout().url"
                        method="post"
                        as="button"
                        class="rounded-full border border-[#00af3c] bg-[#00af3c] px-5 py-2 text-sm font-semibold text-white transition duration-200 ease-out hover:border-[#009630] hover:bg-[#009630] hover:scale-105"
                    >
                        Logout
                    </Link>
                </div>
            </nav>
        </header>

        <!-- Hero Section -->
        <section class="px-6 py-16 lg:px-12 lg:py-24">
            <div class="mx-auto flex max-w-7xl flex-col items-center gap-12 lg:flex-row">
                <!-- Illustration block -->
                <div class="relative w-full max-w-xl overflow-hidden rounded-3xl bg-white shadow-2xl shadow-emerald-900/20 border border-emerald-100 transition duration-200 ease-out hover:shadow-emerald-800/40 hover:-translate-y-1">
                    <img
                        :src="heroThinkingImgSrc"
                        alt="Thinking about climate solutions"
                        class="w-full h-full object-cover"
                    />
                </div>

                <!-- Text block -->
                <div class="flex-1 space-y-6 text-center lg:text-left">
                
                    <h1 class="text-4xl font-black leading-tight text-black lg:text-5xl">
                        What Is <span class="text-[#00af3c]">ECOLEARN</span>?
                </h1>
                    <p class="text-lg text-slate-900">
                        <span class="text-[#00af3c] font-semibold">ECOLEARN LMS</span> is a free and open-source learning platform that helps students—especially in underserved communities—learn about climate change, sustainability, and environmental protection. It provides easy-to-use tools for students, teachers, and administrators.
                    </p>
                    <div class="flex flex-col items-center gap-4 sm:flex-row lg:items-start">
                <Link
                    v-if="canRegister"
                    :href="register().url"
                            class="inline-flex items-center gap-2 rounded-full border border-[#00af3c] bg-[#00af3c] px-7 py-3 text-base font-semibold text-white transition duration-200 ease-out hover:border-[#009630] hover:bg-[#009630] hover:scale-105"
                >
                    <Play class="h-5 w-5 text-white" />
                    Sign up
                </Link>
                        <Link
                            href="/courses"
                            class="inline-flex items-center gap-2 rounded-full border border-[#00af3c] bg-[#00af3c] px-7 py-3 text-base font-semibold text-white transition duration-200 ease-out hover:border-[#009630] hover:bg-[#009630] hover:scale-105"
                        >
                            Browse courses
                            <ArrowUpRight class="h-5 w-5" />
                        </Link>
                    </div>
                    
                </div>
            </div>
        </section>
        <footer class="bg-[#00af3c] text-white">
            <div class="mx-auto max-w-7xl px-6 py-12 lg:px-12 grid gap-10 lg:grid-cols-4">
                <div class="space-y-3">
                    <div class="inline-flex items-center gap-3 rounded-xl bg-white px-4 py-3 text-[#00af3c] shadow-md shadow-emerald-500/20 transition duration-200 ease-out hover:-translate-y-1 hover:shadow-lg">
                        <AppLogo />
                    </div>
                    <p class="text-sm leading-relaxed text-white/90">
                        ECOLEARN LMS is a free and open-source platform empowering students and educators to learn and teach climate science and sustainability.
                        </p>
                    </div>

                <div>
                    <h3 class="text-lg font-semibold mb-3">Navigation</h3>
                    <ul class="space-y-2 text-sm text-white/90">
                        <li><a href="/" class="transition duration-200 hover:text-white hover:translate-x-1 inline-block">Home</a></li>
                        <li><a href="/courses" class="transition duration-200 hover:text-white hover:translate-x-1 inline-block">Courses</a></li>
                        <li><a href="/login" class="transition duration-200 hover:text-white hover:translate-x-1 inline-block">Login</a></li>
                        <li><a href="/register" class="transition duration-200 hover:text-white hover:translate-x-1 inline-block">Sign up</a></li>
                    </ul>
                </div>

                <div>
                    <h3 class="text-lg font-semibold mb-3">Resources</h3>
                    <ul class="space-y-2 text-sm text-white/90">
                        <li><a href="/#about" class="transition duration-200 hover:text-white hover:translate-x-1 inline-block">About ECOLEARN</a></li>
                        <li><a href="/courses" class="transition duration-200 hover:text-white hover:translate-x-1 inline-block">Browse courses</a></li>
                        <li><a href="/login" class="transition duration-200 hover:text-white hover:translate-x-1 inline-block">Student portal</a></li>
                        <li><a href="/login" class="transition duration-200 hover:text-white hover:translate-x-1 inline-block">Teacher portal</a></li>
                    </ul>
                </div>

                <div>
                    <h3 class="text-lg font-semibold mb-3">Get in touch</h3>
                    <ul class="space-y-2 text-sm text-white/90">
                        <li class="flex items-start gap-2 transition duration-200 hover:translate-x-1">
                            <span class="font-semibold">Email:</span>
                            <a href="mailto:hello@ecolearn.com" class="hover:text-white">hello@ecolearn.com</a>
                        </li>
                        <li class="flex items-start gap-2 transition duration-200 hover:translate-x-1">
                            <span class="font-semibold">Address:</span>
                            <span>123 Greenway, Sustainability City</span>
                        </li>
                    </ul>
                        </div>
                    </div>
            <div class="border-t border-white/20">
                <div class="mx-auto max-w-7xl px-6 py-4 lg:px-12 text-sm text-white/80 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <span>&copy; {{ new Date().getFullYear() }} ECOLEARN. All rights reserved.</span>
                    <span>Learn. Act. Sustain.</span>
                </div>
        </div>
        </footer>
    </div>
</template>
