<script setup>
import { computed } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';

const form = useForm({ email: '' });
const sent = computed(() => usePage().props.flash?.status);
const submit = () => form.post('/forgot-password', { preserveScroll: true });
</script>

<template>
    <Head title="Forgot your password?" />
    <div class="mx-auto max-w-[460px] px-5 pt-10 pb-16">
        <h1 class="mb-[10px] text-[clamp(30px,4vw,42px)] leading-[1.02] tracking-[-0.025em]">Forgot your password?</h1>
        <p class="muted mb-[22px] text-[15px] leading-[1.55]">Enter the email you signed up with and we'll send you a link to choose a new one.</p>
        <form class="flex flex-col gap-[14px]" novalidate @submit.prevent="submit">
            <label class="block">
                <span class="mb-[5px] block font-heading text-[12.5px] font-semibold">Email</span>
                <input v-model="form.email" type="email" autocomplete="email" placeholder="you@example.com" class="field" :class="{ 'is-bad': form.errors.email }" />
                <span v-if="form.errors.email" class="mt-[5px] block text-xs text-danger">{{ form.errors.email }}</span>
            </label>
            <button type="submit" class="btn btn-primary min-h-[42px] justify-center" :disabled="form.processing">Send the link</button>
        </form>
        <div class="muted mt-[22px] border-t border-divider pt-4 text-[13.5px]">
            Remembered it? <Link href="/login" class="font-heading font-bold">Log in</Link>
        </div>
        <p v-if="sent" class="sr-only" role="alert">{{ sent }}</p>
    </div>
</template>
