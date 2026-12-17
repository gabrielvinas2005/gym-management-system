<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { api, extractValidationErrors } from '@/api/client';
import { useAuth } from '@/stores/auth';

interface AttendanceRow {
    id: number;
    member_name: string;
    member_code: string;
    checked_in_at: string;
    checked_out_at: string | null;
    method: string;
}

const { setFlash } = useAuth();
const logs = ref<AttendanceRow[]>([]);
const errors = ref<Record<string, string>>({});
const processing = ref(false);

const form = reactive({
    member_code: '',
    method: 'manual',
});

async function loadLogs(): Promise<void> {
    const res = await api.get<{ logs: AttendanceRow[] }>('/api/attendance');
    logs.value = res.logs;
}

async function checkIn(): Promise<void> {
    processing.value = true;
    errors.value = {};

    try {
        const res = await api.post<{ message: string }>('/api/attendance/check-in', form);
        form.member_code = '';
        setFlash(res.message);
        await loadLogs();
    } catch (error) {
        errors.value = extractValidationErrors(error);
    } finally {
        processing.value = false;
    }
}

async function checkOut(id: number): Promise<void> {
    const res = await api.post<{ message: string }>(`/api/attendance/${id}/check-out`);
    setFlash(res.message);
    await loadLogs();
}

onMounted(loadLogs);
</script>

<template>
    <AuthenticatedLayout>
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-slate-900">Member Check-In</h2>
                <form class="mt-4 space-y-3" @submit.prevent="checkIn">
                    <div>
                        <label for="member_code" class="block text-sm font-medium text-slate-700">Member Code</label>
                        <input
                            id="member_code"
                            v-model="form.member_code"
                            type="text"
                            placeholder="MEM-XXXXXX"
                            required
                            class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono uppercase"
                        >
                        <p v-if="errors.member_code || errors.member" class="mt-1 text-xs text-red-600">
                            {{ errors.member_code || errors.member }}
                        </p>
                    </div>

                    <button type="submit" :disabled="processing" class="w-full rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                        Check In
                    </button>
                </form>
            </div>

            <div class="lg:col-span-2 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-slate-600">Member</th>
                            <th class="px-4 py-3 text-left font-medium text-slate-600">Code</th>
                            <th class="px-4 py-3 text-left font-medium text-slate-600">Check In</th>
                            <th class="px-4 py-3 text-left font-medium text-slate-600">Check Out</th>
                            <th class="px-4 py-3 text-right font-medium text-slate-600">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        <tr v-for="log in logs" :key="log.id">
                            <td class="px-4 py-3 font-medium text-slate-900">{{ log.member_name }}</td>
                            <td class="px-4 py-3 font-mono text-xs text-slate-600">{{ log.member_code }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ log.checked_in_at }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ log.checked_out_at ?? 'In gym' }}</td>
                            <td class="px-4 py-3 text-right">
                                <button
                                    v-if="!log.checked_out_at"
                                    type="button"
                                    class="font-medium text-blue-600 hover:text-blue-700"
                                    @click="checkOut(log.id)"
                                >
                                    Check Out
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
