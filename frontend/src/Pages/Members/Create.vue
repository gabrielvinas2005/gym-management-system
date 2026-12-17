<script setup lang="ts">
import { reactive, ref } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { api, extractValidationErrors } from '@/api/client';
import { useAuth } from '@/stores/auth';
import type { MemberRecord } from '@/types/member';

const router = useRouter();
const { setFlash } = useAuth();

const form = reactive({
    name: '',
    email: '',
    password: '',
    phone: '',
    date_of_birth: '',
    address: '',
    emergency_contact_name: '',
    emergency_contact_phone: '',
    joined_at: new Date().toISOString().slice(0, 10),
    notes: '',
});

const errors = ref<Record<string, string>>({});
const processing = ref(false);

async function submit(): Promise<void> {
    processing.value = true;
    errors.value = {};

    try {
        const res = await api.post<{ message: string; member: MemberRecord }>('/api/members', form);
        setFlash(res.message);
        await router.push(`/members/${res.member.id}`);
    } catch (error) {
        errors.value = extractValidationErrors(error);
    } finally {
        processing.value = false;
    }
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="mx-auto max-w-2xl rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <h1 class="text-xl font-semibold text-slate-900">Register New Member</h1>

            <form class="mt-6 space-y-4" @submit.prevent="submit">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="name" class="block text-sm font-medium text-slate-700">Full Name</label>
                        <input id="name" v-model="form.name" type="text" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <p v-if="errors.name" class="mt-1 text-xs text-red-600">{{ errors.name }}</p>
                    </div>
                    <div>
                        <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
                        <input id="email" v-model="form.email" type="email" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <p v-if="errors.email" class="mt-1 text-xs text-red-600">{{ errors.email }}</p>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="phone" class="block text-sm font-medium text-slate-700">Phone</label>
                        <input id="phone" v-model="form.phone" type="text" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="date_of_birth" class="block text-sm font-medium text-slate-700">Date of Birth</label>
                        <input id="date_of_birth" v-model="form.date_of_birth" type="date" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>

                <div>
                    <label for="address" class="block text-sm font-medium text-slate-700">Address</label>
                    <input id="address" v-model="form.address" type="text" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="emergency_contact_name" class="block text-sm font-medium text-slate-700">Emergency Contact Name</label>
                        <input id="emergency_contact_name" v-model="form.emergency_contact_name" type="text" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <p v-if="errors.emergency_contact_name" class="mt-1 text-xs text-red-600">{{ errors.emergency_contact_name }}</p>
                    </div>
                    <div>
                        <label for="emergency_contact_phone" class="block text-sm font-medium text-slate-700">Emergency Contact Phone</label>
                        <input id="emergency_contact_phone" v-model="form.emergency_contact_phone" type="text" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <p v-if="errors.emergency_contact_phone" class="mt-1 text-xs text-red-600">{{ errors.emergency_contact_phone }}</p>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="joined_at" class="block text-sm font-medium text-slate-700">Join Date</label>
                        <input id="joined_at" v-model="form.joined_at" type="date" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="password" class="block text-sm font-medium text-slate-700">Initial Password (optional)</label>
                        <input id="password" v-model="form.password" type="password" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <p v-if="errors.password" class="mt-1 text-xs text-red-600">{{ errors.password }}</p>
                    </div>
                </div>

                <div>
                    <label for="notes" class="block text-sm font-medium text-slate-700">Notes</label>
                    <textarea id="notes" v-model="form.notes" rows="3" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <RouterLink to="/members" class="text-sm font-medium text-slate-600 hover:text-slate-900">Cancel</RouterLink>
                    <button type="submit" :disabled="processing" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-50">
                        Register Member
                    </button>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
