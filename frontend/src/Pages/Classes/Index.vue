<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import { RouterLink } from 'vue-router';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { api } from '@/api/client';
import { useAuth } from '@/stores/auth';

interface GymClassRow {
    id: number;
    title: string;
    trainer_name: string;
    starts_at: string;
    duration_minutes: number;
    capacity: number;
    confirmed_count: number;
    location: string | null;
    status: string;
}

interface TrainerOption {
    id: number;
    name: string;
}

const { user, setFlash } = useAuth();
const canManage = computed(() => {
    const role = user.value?.role;
    return role === 'admin' || role === 'staff';
});

const classes = ref<GymClassRow[]>([]);
const trainers = ref<TrainerOption[]>([]);
const processing = ref(false);

const form = reactive({
    title: '',
    trainer_id: '' as number | '',
    starts_at: '',
    duration_minutes: 60,
    capacity: 15,
    location: 'Studio A',
});

async function loadClasses(): Promise<void> {
    const res = await api.get<{ classes: GymClassRow[]; trainers: TrainerOption[] }>('/api/classes');
    classes.value = res.classes;
    trainers.value = res.trainers;
    if (!form.trainer_id && res.trainers.length > 0) {
        form.trainer_id = res.trainers[0].id;
    }
}

async function submit(): Promise<void> {
    processing.value = true;
    try {
        const res = await api.post<{ message: string }>('/api/classes', form);
        form.title = '';
        setFlash(res.message);
        await loadClasses();
    } finally {
        processing.value = false;
    }
}

onMounted(loadClasses);
</script>

<template>
    <AuthenticatedLayout>
        <div class="grid gap-6 lg:grid-cols-3">
            <div v-if="canManage" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-slate-900">Schedule Class</h2>
                <form class="mt-4 space-y-3" @submit.prevent="submit">
                    <div>
                        <label for="title" class="block text-sm font-medium text-slate-700">Title</label>
                        <input id="title" v-model="form.title" type="text" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="trainer_id" class="block text-sm font-medium text-slate-700">Trainer</label>
                        <select id="trainer_id" v-model="form.trainer_id" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option v-for="t in trainers" :key="t.id" :value="t.id">{{ t.name }}</option>
                        </select>
                    </div>
                    <div>
                        <label for="starts_at" class="block text-sm font-medium text-slate-700">Starts At</label>
                        <input id="starts_at" v-model="form.starts_at" type="datetime-local" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="duration_minutes" class="block text-sm font-medium text-slate-700">Minutes</label>
                            <input id="duration_minutes" v-model.number="form.duration_minutes" type="number" min="15" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label for="capacity" class="block text-sm font-medium text-slate-700">Capacity</label>
                            <input id="capacity" v-model.number="form.capacity" type="number" min="1" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div>
                        <label for="location" class="block text-sm font-medium text-slate-700">Location</label>
                        <input id="location" v-model="form.location" type="text" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <button type="submit" :disabled="processing" class="w-full rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                        Schedule Class
                    </button>
                </form>
            </div>

            <div :class="canManage ? 'lg:col-span-2' : 'lg:col-span-3'" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-slate-600">Class</th>
                            <th class="px-4 py-3 text-left font-medium text-slate-600">Trainer</th>
                            <th class="px-4 py-3 text-left font-medium text-slate-600">Starts</th>
                            <th class="px-4 py-3 text-left font-medium text-slate-600">Spots</th>
                            <th class="px-4 py-3 text-right font-medium text-slate-600">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        <tr v-for="c in classes" :key="c.id">
                            <td class="px-4 py-3 font-medium text-slate-900">{{ c.title }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ c.trainer_name }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ c.starts_at }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ c.confirmed_count }} / {{ c.capacity }}</td>
                            <td class="px-4 py-3 text-right">
                                <RouterLink :to="`/classes/${c.id}`" class="font-medium text-blue-600 hover:text-blue-700">Roster</RouterLink>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
