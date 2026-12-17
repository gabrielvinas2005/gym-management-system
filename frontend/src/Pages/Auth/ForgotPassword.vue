<script setup lang="ts">
import { ref } from 'vue';
import { RouterLink } from 'vue-router';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { api, extractValidationErrors } from '@/api/client';

const email = ref('');
const status = ref<string | null>(null);
const errors = ref<Record<string, string>>({});
const processing = ref(false);

async function submit(): Promise<void> {
    processing.value = true;
    errors.value = {};
    status.value = null;

    try {
        const res = await api.post<{ status: string }>('/api/forgot-password', { email: email.value });
        status.value = res.status;
    } catch (error) {
        errors.value = extractValidationErrors(error);
    } finally {
        processing.value = false;
    }
}
</script>

<template>
    <GuestLayout title="Reset your password">
        <div v-if="status" class="mb-4 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-700 border border-emerald-200">
            {{ status }}
        </div>

        <form class="space-y-4" @submit.prevent="submit">
            <div>
                <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
                <input
                    id="email"
                    v-model="email"
                    type="email"
                    required
                    autofocus
                    class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                >
                <p v-if="errors.email" class="mt-1 text-xs text-red-600">{{ errors.email }}</p>
            </div>

            <button
                type="submit"
                :disabled="processing"
                class="w-full rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-50"
            >
                Email Password Reset Link
            </button>

            <div class="text-center">
                <RouterLink to="/login" class="text-sm font-medium text-slate-600 hover:text-slate-900">
                    Back to sign in
                </RouterLink>
            </div>
        </form>
    </GuestLayout>
</template>
