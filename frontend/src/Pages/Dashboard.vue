<script setup lang="ts">
import { onMounted, ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { api } from '@/api/client';

interface DashboardData {
    kpis: {
        active_members: number;
        monthly_revenue_cents: number;
        todays_check_ins: number;
        expiring_soon_count: number;
    };
    upcomingClasses: Array<{
        id: number;
        title: string;
        trainer_name: string;
        starts_at: string;
        location: string | null;
    }>;
}

const loading = ref(true);
const kpis = ref<DashboardData['kpis']>({
    active_members: 0,
    monthly_revenue_cents: 0,
    todays_check_ins: 0,
    expiring_soon_count: 0,
});
const upcomingClasses = ref<DashboardData['upcomingClasses']>([]);

onMounted(async () => {
    try {
        const data = await api.get<DashboardData>('/api/dashboard');
        kpis.value = data.kpis;
        upcomingClasses.value = data.upcomingClasses;
    } finally {
        loading.value = false;
    }
});
</script>

<template>
    <AuthenticatedLayout>
        <div v-if="loading" class="text-sm text-slate-500">Loading dashboard...</div>

        <template v-else>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 mb-8">
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-xs font-medium uppercase text-slate-500">Active Members</p>
                    <p class="mt-2 text-2xl font-bold text-slate-900">{{ kpis.active_members }}</p>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-xs font-medium uppercase text-slate-500">Monthly Revenue</p>
                    <p class="mt-2 text-2xl font-bold text-slate-900">₱{{ (kpis.monthly_revenue_cents / 100).toFixed(2) }}</p>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-xs font-medium uppercase text-slate-500">Today's Check-Ins</p>
                    <p class="mt-2 text-2xl font-bold text-slate-900">{{ kpis.todays_check_ins }}</p>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-xs font-medium uppercase text-slate-500">Expiring in 7 Days</p>
                    <p class="mt-2 text-2xl font-bold text-slate-900">{{ kpis.expiring_soon_count }}</p>
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-base font-semibold text-slate-900 mb-4">Upcoming Classes</h2>
                <ul v-if="upcomingClasses.length" class="divide-y divide-slate-200 text-sm">
                    <li v-for="c in upcomingClasses" :key="c.id" class="py-3 flex items-center justify-between">
                        <div>
                            <p class="font-medium text-slate-900">{{ c.title }}</p>
                            <p class="text-xs text-slate-500">Trainer: {{ c.trainer_name }} · {{ c.location ?? 'Main Floor' }}</p>
                        </div>
                        <span class="text-slate-600">{{ c.starts_at }}</span>
                    </li>
                </ul>
                <p v-else class="text-sm text-slate-500">No upcoming classes scheduled.</p>
            </div>
        </template>
    </AuthenticatedLayout>
</template>
