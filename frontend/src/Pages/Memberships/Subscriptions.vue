<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { api } from '@/api/client';
import { useAuth } from '@/stores/auth';

interface SubscriptionRow {
    id: number;
    member_id: number;
    member_name: string;
    member_code: string;
    plan_name: string;
    starts_at: string;
    ends_at: string;
    status: string;
    total_paid_cents: number;
}

interface MemberOption {
    id: number;
    name: string;
    member_code: string;
}

interface PlanOption {
    id: number;
    name: string;
    price_cents: number;
    duration_days: number;
}

const { setFlash } = useAuth();
const subscriptions = ref<SubscriptionRow[]>([]);
const members = ref<MemberOption[]>([]);
const plans = ref<PlanOption[]>([]);
const processing = ref(false);

const form = reactive({
    member_id: '' as number | '',
    membership_plan_id: '' as number | '',
    starts_at: new Date().toISOString().slice(0, 10),
    record_payment: true,
    payment_method: 'cash',
    reference_number: '',
});

async function loadSubscriptions(): Promise<void> {
    const res = await api.get<{
        subscriptions: SubscriptionRow[];
        members: MemberOption[];
        plans: PlanOption[];
    }>('/api/subscriptions');

    subscriptions.value = res.subscriptions;
    members.value = res.members;
    plans.value = res.plans;

    if (!form.member_id && res.members.length > 0) {
        form.member_id = res.members[0].id;
    }
    if (!form.membership_plan_id && res.plans.length > 0) {
        form.membership_plan_id = res.plans[0].id;
    }
}

async function submit(): Promise<void> {
    processing.value = true;
    try {
        const res = await api.post<{ message: string }>('/api/subscriptions', form);
        setFlash(res.message);
        await loadSubscriptions();
    } finally {
        processing.value = false;
    }
}

async function renew(id: number): Promise<void> {
    const res = await api.post<{ message: string }>(`/api/subscriptions/${id}/renew`);
    setFlash(res.message);
    await loadSubscriptions();
}

async function cancel(id: number): Promise<void> {
    const res = await api.post<{ message: string }>(`/api/subscriptions/${id}/cancel`);
    setFlash(res.message);
    await loadSubscriptions();
}

onMounted(loadSubscriptions);
</script>

<template>
    <AuthenticatedLayout>
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-slate-900">Assign Subscription</h2>
                <form class="mt-4 space-y-3" @submit.prevent="submit">
                    <div>
                        <label for="member_id" class="block text-sm font-medium text-slate-700">Member</label>
                        <select id="member_id" v-model="form.member_id" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option v-for="m in members" :key="m.id" :value="m.id">{{ m.name }} ({{ m.member_code }})</option>
                        </select>
                    </div>
                    <div>
                        <label for="membership_plan_id" class="block text-sm font-medium text-slate-700">Plan</label>
                        <select id="membership_plan_id" v-model="form.membership_plan_id" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option v-for="p in plans" :key="p.id" :value="p.id">{{ p.name }} — ₱{{ (p.price_cents / 100).toFixed(2) }}</option>
                        </select>
                    </div>
                    <div>
                        <label for="starts_at" class="block text-sm font-medium text-slate-700">Start Date</label>
                        <input id="starts_at" v-model="form.starts_at" type="date" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                        <input v-model="form.record_payment" type="checkbox" class="rounded border-slate-300">
                        <span>Record payment now</span>
                    </label>
                    <div v-if="form.record_payment">
                        <label for="payment_method" class="block text-sm font-medium text-slate-700">Payment Method</label>
                        <select id="payment_method" v-model="form.payment_method" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="cash">Cash</option>
                            <option value="card">Card</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <button type="submit" :disabled="processing" class="w-full rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                        Assign Subscription
                    </button>
                </form>
            </div>

            <div class="lg:col-span-2 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-slate-600">Member</th>
                            <th class="px-4 py-3 text-left font-medium text-slate-600">Plan</th>
                            <th class="px-4 py-3 text-left font-medium text-slate-600">Period</th>
                            <th class="px-4 py-3 text-left font-medium text-slate-600">Status</th>
                            <th class="px-4 py-3 text-right font-medium text-slate-600">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        <tr v-for="sub in subscriptions" :key="sub.id">
                            <td class="px-4 py-3 font-medium text-slate-900">{{ sub.member_name }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ sub.plan_name }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ sub.starts_at }} → {{ sub.ends_at }}</td>
                            <td class="px-4 py-3 capitalize">{{ sub.status }}</td>
                            <td class="px-4 py-3 text-right space-x-2">
                                <button type="button" class="font-medium text-blue-600 hover:text-blue-700" @click="renew(sub.id)">Renew</button>
                                <button v-if="sub.status === 'active'" type="button" class="font-medium text-red-600 hover:text-red-700" @click="cancel(sub.id)">Cancel</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
