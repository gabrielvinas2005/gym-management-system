<script setup lang="ts">
import { onMounted, ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { api } from '@/api/client';
import { useAuth } from '@/stores/auth';

interface PortalData {
    member: { id: number; member_code: string; status: string } | null;
    activeSubscription: { plan_name: string; starts_at: string; ends_at: string } | null;
    payments: Array<{ id: number; amount_cents: number; payment_method: string; paid_at: string }>;
    upcomingClasses: Array<{
        id: number;
        title: string;
        trainer_name: string;
        starts_at: string;
        capacity: number;
        confirmed_count: number;
        booking_id: number | null;
    }>;
    attendanceLogs: Array<{ id: number; checked_in_at: string; checked_out_at: string | null }>;
}

const { setFlash } = useAuth();
const loading = ref(true);
const portal = ref<PortalData>({
    member: null,
    activeSubscription: null,
    payments: [],
    upcomingClasses: [],
    attendanceLogs: [],
});

async function loadPortal(): Promise<void> {
    try {
        portal.value = await api.get<PortalData>('/api/portal');
    } finally {
        loading.value = false;
    }
}

async function bookClass(classId: number): Promise<void> {
    const res = await api.post<{ message: string }>(`/api/portal/classes/${classId}/book`);
    setFlash(res.message);
    await loadPortal();
}

async function cancelBooking(bookingId: number): Promise<void> {
    const res = await api.del<{ message: string }>(`/api/portal/bookings/${bookingId}`);
    setFlash(res.message);
    await loadPortal();
}

onMounted(loadPortal);
</script>

<template>
    <AuthenticatedLayout>
        <div v-if="loading" class="text-sm text-slate-500">Loading portal...</div>

        <div v-else-if="portal.member" class="space-y-6">
            <div class="grid gap-6 md:grid-cols-2">
                <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h2 class="text-base font-semibold text-slate-900">Your Check-In ID</h2>
                    <p class="mt-2 font-mono text-2xl font-bold text-blue-600">{{ portal.member.member_code }}</p>
                    <p class="mt-1 text-xs uppercase text-slate-500">Status: {{ portal.member.status }}</p>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h2 class="text-base font-semibold text-slate-900">Active Membership</h2>
                    <div v-if="portal.activeSubscription" class="mt-2 text-sm text-slate-700">
                        <p class="font-medium text-slate-900">{{ portal.activeSubscription.plan_name }}</p>
                        <p class="text-xs text-slate-500">{{ portal.activeSubscription.starts_at }} → {{ portal.activeSubscription.ends_at }}</p>
                    </div>
                    <p v-else class="mt-2 text-sm text-slate-500">No active subscription.</p>
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-base font-semibold text-slate-900 mb-4">Upcoming Classes</h2>
                <div v-if="portal.upcomingClasses.length" class="divide-y divide-slate-200 text-sm">
                    <div v-for="c in portal.upcomingClasses" :key="c.id" class="py-3 flex items-center justify-between">
                        <div>
                            <p class="font-medium text-slate-900">{{ c.title }}</p>
                            <p class="text-xs text-slate-500">{{ c.starts_at }} · {{ c.trainer_name }} · {{ c.confirmed_count }}/{{ c.capacity }}</p>
                        </div>
                        <button
                            v-if="c.booking_id"
                            type="button"
                            class="rounded-md bg-red-50 px-3 py-1.5 text-xs font-medium text-red-700 hover:bg-red-100"
                            @click="cancelBooking(c.booking_id)"
                        >
                            Cancel
                        </button>
                        <button
                            v-else
                            type="button"
                            class="rounded-md bg-blue-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-blue-700"
                            @click="bookClass(c.id)"
                        >
                            Book
                        </button>
                    </div>
                </div>
                <p v-else class="text-sm text-slate-500">No upcoming classes available.</p>
            </div>

            <div class="grid gap-6 md:grid-cols-2">
                <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h2 class="text-base font-semibold text-slate-900 mb-3">Recent Check-Ins</h2>
                    <ul v-if="portal.attendanceLogs.length" class="divide-y divide-slate-200 text-sm">
                        <li v-for="log in portal.attendanceLogs" :key="log.id" class="py-2 flex justify-between">
                            <span>{{ log.checked_in_at }}</span>
                            <span class="text-slate-500">{{ log.checked_out_at ?? 'In gym' }}</span>
                        </li>
                    </ul>
                    <p v-else class="text-sm text-slate-500">No attendance history yet.</p>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h2 class="text-base font-semibold text-slate-900 mb-3">Payment History</h2>
                    <ul v-if="portal.payments.length" class="divide-y divide-slate-200 text-sm">
                        <li v-for="p in portal.payments" :key="p.id" class="py-2 flex justify-between">
                            <span>{{ p.paid_at }} ({{ p.payment_method }})</span>
                            <span class="font-medium">₱{{ (p.amount_cents / 100).toFixed(2) }}</span>
                        </li>
                    </ul>
                    <p v-else class="text-sm text-slate-500">No payments recorded.</p>
                </div>
            </div>
        </div>
        <div v-else class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm text-sm text-slate-600">
            Your member profile is not linked yet. Please contact staff.
        </div>
    </AuthenticatedLayout>
</template>
