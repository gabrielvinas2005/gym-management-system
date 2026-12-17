<script setup lang="ts">
import { reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { api, extractValidationErrors } from '@/api/client';
import { useAuth } from '@/stores/auth';

const route = useRoute();
const router = useRouter();
const { setFlash } = useAuth();

const form = reactive({
    token: String(route.params.token ?? ''),
    email: String(route.query.email ?? ''),
    password: '',
    password_confirmation: '',
});

const errors = ref<Record<string, string>>({});
const processing = ref(false);

async function submit(): Promise<void> {
    processing.value = true;
    errors.value = {};

    try {
        const res = await api.post<{ status: string }>('/api/reset-password', form);
        setFlash(res.status);
        await router.push('/login');
    } catch (error) {
        errors.value = extractValidationErrors(error);
    } finally {
        form.password = '';
        form.password_confirmation = '';
        processing.value = false;
    }
}
</script>

<template>
    <GuestLayout title="Choose a new password">
        <form class="space-y-4" @submit.prevent="submit">
            <div>
                <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
                <input
                    id="email"
                    v-model="form.email"
                    type="email"
                    required
                    class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                >
                <p v-if="errors.email" class="mt-1 text-xs text-red-600">{{ errors.email }}</p>
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-slate-700">New Password</label>
                <input
                    id="password"
                    v-model="form.password"
                    type="password"
                    required
                    class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                >
                <p v-if="errors.password" class="mt-1 text-xs text-red-600">{{ errors.password }}</p>
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-slate-700">Confirm Password</label>
                <input
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    type="password"
                    required
                    class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                >
            </div>

            <button
                type="submit"
                :disabled="processing"
                class="w-full rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-50"
            >
                Reset Password
            </button>
        </form>
    </GuestLayout>
</template>
