<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { RouterLink } from 'vue-router';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { api } from '@/api/client';
import type { AuthUser } from '@/types/auth';

const users = ref<AuthUser[]>([]);
const loading = ref(true);

onMounted(async () => {
    try {
        const res = await api.get<{ users: AuthUser[] }>('/api/admin/users');
        users.value = res.users;
    } finally {
        loading.value = false;
    }
});
</script>

<template>
    <AuthenticatedLayout>
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-xl font-semibold text-slate-900">Staff &amp; Trainer Accounts</h1>
                <p class="text-sm text-slate-600">Manage employee access and account status.</p>
            </div>

            <RouterLink
                to="/admin/users/create"
                class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-700"
            >
                New Account
            </RouterLink>
        </div>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-4 py-3 text-left font-medium text-slate-600">Name</th>
                        <th class="px-4 py-3 text-left font-medium text-slate-600">Email</th>
                        <th class="px-4 py-3 text-left font-medium text-slate-600">Role</th>
                        <th class="px-4 py-3 text-left font-medium text-slate-600">Status</th>
                        <th class="px-4 py-3 text-right font-medium text-slate-600">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    <tr v-if="loading">
                        <td colspan="5" class="px-4 py-6 text-center text-slate-500">Loading...</td>
                    </tr>
                    <tr v-for="user in users" v-else :key="user.id">
                        <td class="px-4 py-3 font-medium text-slate-900">{{ user.name }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ user.email }}</td>
                        <td class="px-4 py-3 uppercase text-xs font-semibold text-slate-700">{{ user.role }}</td>
                        <td class="px-4 py-3">
                            <span
                                :class="user.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600'"
                                class="rounded-full px-2.5 py-0.5 text-xs font-medium"
                            >
                                {{ user.is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <RouterLink
                                :to="`/admin/users/${user.id}/edit`"
                                class="font-medium text-blue-600 hover:text-blue-700"
                            >
                                Edit
                            </RouterLink>
                        </td>
                    </tr>
                    <tr v-if="!loading && users.length === 0">
                        <td colspan="5" class="px-4 py-6 text-center text-slate-500">
                            No staff or trainer accounts found.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </AuthenticatedLayout>
</template>
