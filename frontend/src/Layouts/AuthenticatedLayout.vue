<script setup lang="ts">
import { computed } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import { useAuth } from '@/stores/auth';

const router = useRouter();
const { user, flashStatus, logout } = useAuth();

const isStaffSide = computed(() => user.value !== null && ['admin', 'staff', 'trainer'].includes(user.value.role));
const isAdmin = computed(() => user.value?.role === 'admin');
const isAdminOrStaff = computed(() => user.value !== null && ['admin', 'staff'].includes(user.value.role));
const isMember = computed(() => user.value?.role === 'member');

async function handleSignOut(): Promise<void> {
    await logout();
    await router.push('/login');
}
</script>

<template>
    <div class="min-h-screen bg-slate-50">
        <header class="border-b border-slate-200 bg-white">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3 sm:px-6 lg:px-8">
                <div class="flex items-center gap-6">
                    <div class="flex flex-col">
                        <span class="text-lg font-bold tracking-tight text-slate-900 leading-tight">Fitness King</span>
                        <span class="text-[11px] font-medium text-slate-500 leading-none">Moonwalk, Parañaque</span>
                    </div>

                    <nav class="flex items-center gap-4 text-sm font-medium">
                        <RouterLink
                            v-if="isStaffSide"
                            to="/dashboard"
                            class="text-slate-700 hover:text-blue-600"
                        >
                            Dashboard
                        </RouterLink>
                        <RouterLink
                            v-if="isStaffSide"
                            to="/members"
                            class="text-slate-700 hover:text-blue-600"
                        >
                            Members
                        </RouterLink>
                        <RouterLink
                            v-if="isStaffSide"
                            to="/classes"
                            class="text-slate-700 hover:text-blue-600"
                        >
                            Classes
                        </RouterLink>
                        <RouterLink
                            v-if="isAdminOrStaff"
                            to="/attendance"
                            class="text-slate-700 hover:text-blue-600"
                        >
                            Attendance
                        </RouterLink>
                        <RouterLink
                            v-if="isAdminOrStaff"
                            to="/subscriptions"
                            class="text-slate-700 hover:text-blue-600"
                        >
                            Subscriptions
                        </RouterLink>
                        <RouterLink
                            v-if="isAdminOrStaff"
                            to="/membership-plans"
                            class="text-slate-700 hover:text-blue-600"
                        >
                            Plans
                        </RouterLink>
                        <RouterLink
                            v-if="isAdmin"
                            to="/admin/users"
                            class="text-slate-700 hover:text-blue-600"
                        >
                            Users
                        </RouterLink>
                        <RouterLink
                            v-if="isMember"
                            to="/portal"
                            class="text-slate-700 hover:text-blue-600"
                        >
                            Member Portal
                        </RouterLink>
                    </nav>
                </div>

                <div v-if="user" class="flex items-center gap-4 text-sm">
                    <span class="text-slate-600">
                        {{ user.name }}
                        <span class="ml-1 rounded bg-slate-100 px-2 py-0.5 text-xs font-medium uppercase text-slate-700">
                            {{ user.role }}
                        </span>
                    </span>

                    <RouterLink to="/profile" class="text-slate-700 hover:text-blue-600">
                        Profile
                    </RouterLink>

                    <button
                        type="button"
                        class="rounded-md bg-slate-100 px-3 py-1.5 font-medium text-slate-700 hover:bg-slate-200"
                        @click="handleSignOut"
                    >
                        Sign out
                    </button>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <div
                v-if="flashStatus"
                class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700"
            >
                {{ flashStatus }}
            </div>

            <slot />
        </main>

        <footer class="border-t border-slate-200 bg-white mt-12">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-2 px-4 py-4 text-xs text-slate-500 sm:px-6 lg:px-8">
                <span>Fitness King · 324 Stafford St., Moonwalk Village, Parañaque · (02) 834 9117 · fitnessking1016@gmail.com</span>
                <span>Mon–Fri 6am–12pm &amp; 3pm–9pm · Sat 6am–12nn &amp; 2pm–8pm · Sun 8am–12nn</span>
            </div>
        </footer>
    </div>
</template>
