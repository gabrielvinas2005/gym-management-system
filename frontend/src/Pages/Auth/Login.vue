<script setup lang="ts">
import { reactive, ref } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { extractValidationErrors } from '@/api/client';
import { useAuth } from '@/stores/auth';

const router = useRouter();
const { login, flashStatus, setFlash } = useAuth();

const form = reactive({
    email: '',
    password: '',
    remember: false,
});

const errors = ref<Record<string, string>>({});
const processing = ref(false);

async function submit(): Promise<void> {
    processing.value = true;
    errors.value = {};

    try {
        const result = await login({
            email: form.email,
            password: form.password,
            remember: form.remember,
        });
        setFlash(null);
        await router.push(result.redirect_to);
    } catch (error) {
        errors.value = extractValidationErrors(error);
    } finally {
        form.password = '';
        processing.value = false;
    }
}
</script>

<template>
    <GuestLayout title="Sign in to your account">
        <div v-if="flashStatus" class="mb-4 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-700 border border-emerald-200">
            {{ flashStatus }}
        </div>

        <form class="space-y-4" @submit.prevent="submit">
            <div>
                <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
                <input
                    id="email"
                    v-model="form.email"
                    type="email"
                    required
                    autofocus
                    autocomplete="username"
                    class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600"
                >
                <p v-if="errors.email" class="mt-1 text-xs text-red-600">
                    {{ errors.email }}
                </p>
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-slate-700">Password</label>
                <input
                    id="password"
                    v-model="form.password"
                    type="password"
                    required
                    autocomplete="current-password"
                    class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600"
                >
                <p v-if="errors.password" class="mt-1 text-xs text-red-600">
                    {{ errors.password }}
                </p>
            </div>

            <div class="flex items-center justify-between">
                <label class="inline-flex items-center gap-2 text-sm text-slate-600">
                    <input
                        v-model="form.remember"
                        type="checkbox"
                        class="rounded border-slate-300 text-blue-600 focus:ring-blue-600"
                    >
                    <span>Remember me</span>
                </label>

                <RouterLink to="/forgot-password" class="text-sm font-medium text-blue-600 hover:text-blue-700">
                    Forgot password?
                </RouterLink>
            </div>

            <button
                type="submit"
                :disabled="processing"
                class="w-full rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-700 disabled:opacity-50"
            >
                {{ processing ? 'Signing in...' : 'Sign in' }}
            </button>
        </form>
    </GuestLayout>
</template>
