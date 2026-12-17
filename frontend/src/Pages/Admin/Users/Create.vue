<script setup lang="ts">
import { reactive, ref } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { api, extractValidationErrors } from '@/api/client';
import { useAuth } from '@/stores/auth';

const router = useRouter();
const { setFlash } = useAuth();

const form = reactive({
    name: '',
    email: '',
    role: 'staff' as 'staff' | 'trainer',
    password: '',
    password_confirmation: '',
});

const errors = ref<Record<string, string>>({});
const processing = ref(false);

async function submit(): Promise<void> {
    processing.value = true;
    errors.value = {};

    try {
        const res = await api.post<{ message: string }>('/api/admin/users', form);
        setFlash(res.message);
        await router.push('/admin/users');
    } catch (error) {
        errors.value = extractValidationErrors(error);
    } finally {
        processing.value = false;
    }
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="mx-auto max-w-lg rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <h1 class="text-xl font-semibold text-slate-900">Create Staff / Trainer Account</h1>

            <form class="mt-6 space-y-4" @submit.prevent="submit">
                <div>
                    <label for="name" class="block text-sm font-medium text-slate-700">Name</label>
                    <input
                        id="name"
                        v-model="form.name"
                        type="text"
                        required
                        class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    >
                    <p v-if="errors.name" class="mt-1 text-xs text-red-600">{{ errors.name }}</p>
                </div>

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
                    <label for="role" class="block text-sm font-medium text-slate-700">Role</label>
                    <select
                        id="role"
                        v-model="form.role"
                        class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    >
                        <option value="staff">Staff</option>
                        <option value="trainer">Trainer</option>
                    </select>
                    <p v-if="errors.role" class="mt-1 text-xs text-red-600">{{ errors.role }}</p>
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-slate-700">Password</label>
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

                <div class="flex items-center justify-end gap-3 pt-2">
                    <RouterLink to="/admin/users" class="text-sm font-medium text-slate-600 hover:text-slate-900">Cancel</RouterLink>
                    <button
                        type="submit"
                        :disabled="processing"
                        class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-50"
                    >
                        Create Account
                    </button>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
