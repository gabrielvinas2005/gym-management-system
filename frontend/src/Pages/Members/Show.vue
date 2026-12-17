<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { api } from '@/api/client';
import { useAuth } from '@/stores/auth';
import type { MemberRecord } from '@/types/member';

const route = useRoute();
const { user } = useAuth();
const memberId = String(route.params.id);

const member = ref<MemberRecord | null>(null);
const loading = ref(true);

const canManage = computed(() => {
    const role = user.value?.role;
    return role === 'admin' || role === 'staff';
});

onMounted(async () => {
    try {
        const res = await api.get<{ member: MemberRecord }>(`/api/members/${memberId}`);
        member.value = res.member;
    } finally {
        loading.value = false;
    }
});
</script>

<template>
    <AuthenticatedLayout>
        <div v-if="loading" class="text-sm text-slate-500">Loading member...</div>

        <template v-else-if="member">
            <div class="mb-6 flex items-center justify-between">
                <div>
                    <h1 class="text-xl font-semibold text-slate-900">{{ member.user.name }}</h1>
                    <p class="text-sm font-mono text-slate-600">{{ member.member_code }}</p>
                </div>

                <div class="flex items-center gap-3">
                    <RouterLink to="/members" class="text-sm font-medium text-slate-600 hover:text-slate-900">
                        Back to Members
                    </RouterLink>
                    <RouterLink
                        v-if="canManage"
                        :to="`/members/${member.id}/edit`"
                        class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700"
                    >
                        Edit Member
                    </RouterLink>
                </div>
            </div>

            <div class="grid gap-6 md:grid-cols-2">
                <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm space-y-3 text-sm">
                    <h2 class="text-base font-semibold text-slate-900">Profile Details</h2>
                    <p><span class="text-slate-500">Email:</span> {{ member.user.email }}</p>
                    <p><span class="text-slate-500">Phone:</span> {{ member.phone ?? '—' }}</p>
                    <p><span class="text-slate-500">Date of Birth:</span> {{ member.date_of_birth ?? '—' }}</p>
                    <p><span class="text-slate-500">Address:</span> {{ member.address ?? '—' }}</p>
                    <p><span class="text-slate-500">Joined:</span> {{ member.joined_at }}</p>
                    <p><span class="text-slate-500">Status:</span> <span class="capitalize font-medium">{{ member.status }}</span></p>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm space-y-3 text-sm">
                    <h2 class="text-base font-semibold text-slate-900">Emergency Contact &amp; Notes</h2>
                    <p><span class="text-slate-500">Contact Name:</span> {{ member.emergency_contact_name }}</p>
                    <p><span class="text-slate-500">Contact Phone:</span> {{ member.emergency_contact_phone }}</p>
                    <p><span class="text-slate-500">Notes:</span> {{ member.notes ?? '—' }}</p>
                </div>
            </div>
        </template>
    </AuthenticatedLayout>
</template>
