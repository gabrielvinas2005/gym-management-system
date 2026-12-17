<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { api } from '@/api/client';
import { useAuth } from '@/stores/auth';

interface Plan {
    id: number;
    name: string;
    description: string | null;
    duration_days: number;
    price_cents: number;
    is_active: boolean;
}

const { setFlash } = useAuth();
const plans = ref<Plan[]>([]);
const processing = ref(false);

const form = reactive({
    name: '',
    description: '',
    duration_days: 30,
    price_cents: 4900,
    is_active: true,
});

async function loadPlans(): Promise<void> {
    const res = await api.get<{ plans: Plan[] }>('/api/membership-plans');
    plans.value = res.plans;
}

async function submit(): Promise<void> {
    processing.value = true;
    try {
        const res = await api.post<{ message: string }>('/api/membership-plans', form);
        form.name = '';
        form.description = '';
        setFlash(res.message);
        await loadPlans();
    } finally {
        processing.value = false;
    }
}

async function toggleActive(plan: Plan): Promise<void> {
    const res = await api.put<{ message: string }>(`/api/membership-plans/${plan.id}`, {
        name: plan.name,
        description: plan.description,
        duration_days: plan.duration_days,
        price_cents: plan.price_cents,
        is_active: !plan.is_active,
    });
    setFlash(res.message);
    await loadPlans();
}

onMounted(loadPlans);
</script>

<template>
    <AuthenticatedLayout>
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-slate-900">Create Plan</h2>
                <form class="mt-4 space-y-3" @submit.prevent="submit">
                    <div>
                        <label for="plan_name" class="block text-sm font-medium text-slate-700">Name</label>
                        <input id="plan_name" v-model="form.name" type="text" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="duration_days" class="block text-sm font-medium text-slate-700">Duration (days)</label>
                        <input id="duration_days" v-model.number="form.duration_days" type="number" min="1" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="price_cents" class="block text-sm font-medium text-slate-700">Price (cents)</label>
                        <input id="price_cents" v-model.number="form.price_cents" type="number" min="0" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="description" class="block text-sm font-medium text-slate-700">Description</label>
                        <textarea id="description" v-model="form.description" rows="2" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                    <button type="submit" :disabled="processing" class="w-full rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                        Add Plan
                    </button>
                </form>
            </div>

            <div class="lg:col-span-2 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-slate-600">Plan</th>
                            <th class="px-4 py-3 text-left font-medium text-slate-600">Duration</th>
                            <th class="px-4 py-3 text-left font-medium text-slate-600">Price</th>
                            <th class="px-4 py-3 text-left font-medium text-slate-600">Status</th>
                            <th class="px-4 py-3 text-right font-medium text-slate-600">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        <tr v-for="plan in plans" :key="plan.id">
                            <td class="px-4 py-3 font-medium text-slate-900">{{ plan.name }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ plan.duration_days }} days</td>
                            <td class="px-4 py-3 text-slate-600">₱{{ (plan.price_cents / 100).toFixed(2) }}</td>
                            <td class="px-4 py-3">
                                <span :class="plan.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600'" class="rounded-full px-2.5 py-0.5 text-xs font-medium">
                                    {{ plan.is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <button type="button" class="text-sm font-medium text-blue-600 hover:text-blue-700" @click="toggleActive(plan)">
                                    {{ plan.is_active ? 'Deactivate' : 'Activate' }}
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
