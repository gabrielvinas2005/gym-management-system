<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { api, extractValidationErrors } from '@/api/client';
import { useAuth } from '@/stores/auth';

interface GymClassDetail {
    id: number;
    title: string;
    description: string | null;
    trainer_name: string;
    starts_at: string;
    duration_minutes: number;
    capacity: number;
    location: string | null;
    status: string;
}

interface BookingRow {
    id: number;
    member_name: string;
    member_code: string;
    status: string;
}

interface MemberOption {
    id: number;
    name: string;
    member_code: string;
}

const route = useRoute();
const { user, setFlash } = useAuth();
const classId = String(route.params.id);

const canManage = computed(() => {
    const role = user.value?.role;
    return role === 'admin' || role === 'staff';
});

const gymClass = ref<GymClassDetail | null>(null);
const bookings = ref<BookingRow[]>([]);
const members = ref<MemberOption[]>([]);
const memberId = ref<number | ''>('');
const errors = ref<Record<string, string>>({});
const processing = ref(false);

async function loadClass(): Promise<void> {
    const res = await api.get<{
        gymClass: GymClassDetail;
        bookings: BookingRow[];
        members: MemberOption[];
    }>(`/api/classes/${classId}`);

    gymClass.value = res.gymClass;
    bookings.value = res.bookings;
    members.value = res.members;
    if (!memberId.value && res.members.length > 0) {
        memberId.value = res.members[0].id;
    }
}

async function bookMember(): Promise<void> {
    processing.value = true;
    errors.value = {};

    try {
        const res = await api.post<{ message: string }>(`/api/classes/${classId}/book`, {
            member_id: memberId.value,
        });
        setFlash(res.message);
        await loadClass();
    } catch (error) {
        errors.value = extractValidationErrors(error);
    } finally {
        processing.value = false;
    }
}

async function cancelBooking(bookingId: number): Promise<void> {
    const res = await api.post<{ message: string }>(`/api/bookings/${bookingId}/cancel`);
    setFlash(res.message);
    await loadClass();
}

onMounted(loadClass);
</script>

<template>
    <AuthenticatedLayout>
        <div v-if="!gymClass" class="text-sm text-slate-500">Loading class...</div>

        <template v-else>
            <div class="mb-6 flex items-center justify-between">
                <div>
                    <h1 class="text-xl font-semibold text-slate-900">{{ gymClass.title }}</h1>
                    <p class="text-sm text-slate-600">{{ gymClass.starts_at }} · Trainer: {{ gymClass.trainer_name }} · {{ gymClass.location ?? 'Main Floor' }}</p>
                </div>
                <RouterLink to="/classes" class="text-sm font-medium text-slate-600 hover:text-slate-900">Back to Classes</RouterLink>
            </div>

            <div class="grid gap-6 lg:grid-cols-3">
                <div v-if="canManage" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h2 class="text-base font-semibold text-slate-900">Book Member</h2>
                    <form class="mt-4 space-y-3" @submit.prevent="bookMember">
                        <select v-model="memberId" required class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option v-for="m in members" :key="m.id" :value="m.id">{{ m.name }} ({{ m.member_code }})</option>
                        </select>
                        <p v-if="errors.member_id || errors.class" class="text-xs text-red-600">
                            {{ errors.member_id || errors.class }}
                        </p>
                        <button type="submit" :disabled="processing" class="w-full rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                            Book Member
                        </button>
                    </form>
                </div>

                <div :class="canManage ? 'lg:col-span-2' : 'lg:col-span-3'" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-4 py-3 text-left font-medium text-slate-600">Member</th>
                                <th class="px-4 py-3 text-left font-medium text-slate-600">Code</th>
                                <th class="px-4 py-3 text-left font-medium text-slate-600">Status</th>
                                <th v-if="canManage" class="px-4 py-3 text-right font-medium text-slate-600">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            <tr v-for="b in bookings" :key="b.id">
                                <td class="px-4 py-3 font-medium text-slate-900">{{ b.member_name }}</td>
                                <td class="px-4 py-3 font-mono text-xs text-slate-600">{{ b.member_code }}</td>
                                <td class="px-4 py-3 capitalize">{{ b.status }}</td>
                                <td v-if="canManage" class="px-4 py-3 text-right">
                                    <button v-if="b.status === 'confirmed'" type="button" class="text-sm font-medium text-red-600 hover:text-red-700" @click="cancelBooking(b.id)">
                                        Cancel
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </template>
    </AuthenticatedLayout>
</template>
