<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    token: { type: String, required: true },
    email: { type: String, default: '' },
});

const form = useForm({ token: props.token, email: props.email, password: '', password_confirmation: '' });
const show = ref(false);
const submit = () => form.post('/reset-password', { onFinish: () => form.reset('password', 'password_confirmation') });
</script>

<template>
    <Head title="Choose a new password" />
    <div class="mx-auto max-w-[460px] px-5 pt-10 pb-16">
        <h1 class="mb-[10px] text-[clamp(30px,4vw,42px)] leading-[1.02] tracking-[-0.025em]">Choose a new password.</h1>
        <p class="muted mb-[22px] text-[15px] leading-[1.55]">Use at least 8 characters. This signs you out everywhere else.</p>
        <form class="flex flex-col gap-[14px]" novalidate @submit.prevent="submit">
            <label class="block">
                <span class="mb-[5px] block font-heading text-[12.5px] font-semibold">Email</span>
                <input v-model="form.email" type="email" autocomplete="email" class="field" :class="{ 'is-bad': form.errors.email }" />
                <span v-if="form.errors.email" class="mt-[5px] block text-xs text-danger">
                    {{ form.errors.email }}
                    <Link v-if="form.errors.email.includes('new one')" href="/forgot-password" class="font-semibold">Send a new link</Link>
                </span>
            </label>
            <label class="block">
                <span class="mb-[5px] flex items-baseline justify-between gap-[10px]">
                    <span class="font-heading text-[12.5px] font-semibold">New password</span>
                    <button type="button" class="text-xs text-accent" @click="show = !show">{{ show ? 'Hide' : 'Show' }}</button>
                </span>
                <input v-model="form.password" :type="show ? 'text' : 'password'" autocomplete="new-password" class="field" :class="{ 'is-bad': form.errors.password }" />
                <span v-if="form.errors.password" class="mt-[5px] block text-xs text-danger">{{ form.errors.password }}</span>
            </label>
            <label class="block">
                <span class="mb-[5px] block font-heading text-[12.5px] font-semibold">New password again</span>
                <input v-model="form.password_confirmation" :type="show ? 'text' : 'password'" autocomplete="new-password" class="field" />
            </label>
            <button type="submit" class="btn btn-primary min-h-[42px] justify-center" :disabled="form.processing">Save my new password</button>
        </form>
    </div>
</template>
