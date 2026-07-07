<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div
        class="flex min-h-screen flex-col items-center justify-center pt-6 sm:pt-0 finance-app-container"
    >
        <div class="mb-8">
            <Link href="/" class="flex flex-col items-center gap-2 group transition-transform duration-300 hover:scale-105">
                <div class="w-16 h-16 rounded-2xl bg-gradient-to-tr from-teal-500 to-emerald-400 flex items-center justify-center shadow-lg shadow-teal-500/20 ring-1 ring-white/10">
                    <ApplicationLogo class="h-10 w-10 fill-slate-900" />
                </div>
                <span class="text-2xl font-extrabold premium-font-display tracking-widest text-slate-100 mt-3">
                    FINANCE<span class="text-[var(--color-primary)]">MONITOR</span>
                </span>
            </Link>
        </div>

        <div
            class="w-full sm:max-w-md premium-card"
        >
            <slot />
        </div>
    </div>
</template>
