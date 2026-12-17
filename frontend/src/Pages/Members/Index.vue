<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { RouterLink, useRoute, useRouter } from 'vue-router';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { api } from '@/api/client';
import { useAuth } from '@/stores/auth';
import type { MemberRecord } from '@/types/member';

const route = useRoute();
const router = useRouter();
const { user } = useAuth();

const canManage = computed(() => {
    const role = user.value?.role;
    return role === 'admin' || role === 'staff';
});

const members = ref<MemberRecord[]>([]);
const loading = ref(true);
const search = ref(String(route.query.search ?? ''));
const status = ref(String(route.query.status ?? ''));

async function fetchMembers(): Promise<void> {
    loading.value = true;
    try {
        const params = new globalThis.URLSearchParams();
        if (search.value) {
            params.set('search', search.value);
        }
        if (status.value) {
            params.set('status', status.value);
        }
        const qs = params.toString();
        const res = await api.get<{ members: MemberRecord[] }>(`/api/members${qs ? `?${qs}` : ''}`);
        members.value = res.members;
    } finally {
        loading.value = false;
    }
}

async function applyFilters(): Promise<void> {
    await router.replace({
        query: {
            search: search.value || undefined,
            status: status.value || undefined,
        },
    });
    await fetchMembers();
}

function statusBadgeClass(memberStatus: MemberRecord['status']): string {
    if (memberStatus === 'active') {
        return 'bg-emerald-50 text-emerald-700';
    }
    if (memberStatus === 'frozen') {
        return 'bg-amber-50 text-amber-700';
    }
    return 'bg-red-50 text-red-700';
}

onMounted(fetchMembers);
</script>

<template>
    <AuthenticatedLayout>
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-xl font-semibold text-slate-900">Members</h1>
                <p class="text-sm text-slate-600">Browse gym members and membership status.</p>
            </div>

            <RouterLink
                v-if="canManage"
                to="/members/create"
                class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-700"
            >
                New Member
            </RouterLink>
        </div>

        <form class="mb-4 flex flex-wrap gap-3" @submit.prevent="applyFilters">
            <input
                v-model="search"
                type="search"
                placeholder="Search name, email, or code..."
                class="w-full max-w-xs rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"
            >
            <select
                v-model="status"
                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"
                @change="applyFilters"
            >
                <option value="">All statuses</option>
                <option value="active">Active</option>
                <option value="frozen">Frozen</option>
                <option value="expired">Expired</option>
            </select>
            <button
                type="submit"
                class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
            >
                Filter
            </button>
        </form>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-4 py-3 text-left font-medium text-slate-600">Code</th>
                        <th class="px-4 py-3 text-left font-medium text-slate-600">Name</th>
                        <th class="px-4 py-3 text-left font-medium text-slate-600">Email</th>
                        <th class="px-4 py-3 text-left font-medium text-slate-600">Status</th>
                        <th class="px-4 py-3 text-right font-medium text-slate-600">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    <tr v-if="loading">
                        <td colspan="5" class="px-4 py-6 text-center text-slate-500">Loading...</td>
                    </tr>
                    <tr v-for="member in members" v-else :key="member.id">
                        <td class="px-4 py-3 font-mono text-xs text-slate-700">{{ member.member_code }}</td>
                        <td class="px-4 py-3 font-medium text-slate-900">{{ member.user.name }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ member.user.email }}</td>
                        <td class="px-4 py-3">
                            <span
                                :class="statusBadgeClass(member.status)"
                                class="rounded-full px-2.5 py-0.5 text-xs font-medium capitalize"
                            >
                                {{ member.status }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right space-x-3">
                            <RouterLink
                                :to="`/members/${member.id}`"
                                class="font-medium text-slate-700 hover:text-blue-600"
                            >
                                View
                            </RouterLink>
                            <RouterLink
                                v-if="canManage"
                                :to="`/members/${member.id}/edit`"
                                class="font-medium text-blue-600 hover:text-blue-700"
                            >
                                Edit
                            </RouterLink>
                        </td>
                    </tr>
                    <tr v-if="!loading && members.length === 0">
                        <td colspan="5" class="px-4 py-6 text-center text-slate-500">
                            No members found.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </AuthenticatedLayout>
</template>
